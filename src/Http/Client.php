<?php

namespace MsITXpress\Gateway\Http;

use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use MsITXpress\Gateway\Exceptions\ConfigurationException;
use MsITXpress\Gateway\Exceptions\ConnectionException;
use MsITXpress\Gateway\Exceptions\GatewayException;

/**
 * Talks to {service}.msitxpress.com/api/v1 with the account's API key and
 * turns every error into a typed exception.
 */
class Client
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly Factory $http, private readonly array $config) {}

    public function baseUrl(string $service): string
    {
        $url = $this->config['url'] ?: ($this->config['urls'][$service] ?? null);

        if (! $url) {
            throw new ConfigurationException("No URL is configured for the {$service} service.");
        }

        return rtrim((string) $url, '/');
    }

    /** @return array<string, string> every service's base URL */
    public function baseUrls(): array
    {
        return collect(array_keys($this->config['urls'] ?? []))
            ->mapWithKeys(fn (string $service) => [$service => $this->baseUrl($service)])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  bool  $safeToRetry  true when repeating the request can never charge twice
     * @param  list<int>  $accept  statuses returned as a body instead of thrown
     * @return array<string, mixed>
     */
    public function json(string $service, string $method, string $path, array $data = [], bool $safeToRetry = false, ?string $idempotencyKey = null, array $accept = [], bool $auth = true): array
    {
        $response = $this->send($service, $method, $path, $data, $safeToRetry, $idempotencyKey, $auth);

        if (in_array($response->status(), $accept, true)) {
            return (array) $response->json();
        }

        $this->throwIfFailed($response);

        return (array) $response->json();
    }

    /** @param array<string, mixed> $data */
    public function send(string $service, string $method, string $path, array $data = [], bool $safeToRetry = false, ?string $idempotencyKey = null, bool $auth = true, ?string $body = null, ?string $contentType = null): Response
    {
        $method = strtoupper($method);
        $safeToRetry = $safeToRetry || $method === 'GET' || $idempotencyKey !== null;
        $request = $this->request($auth, $idempotencyKey, $safeToRetry);
        $url = $this->baseUrl($service).'/'.ltrim($path, '/');

        try {
            if ($body !== null) {
                return $request->withBody($body, (string) $contentType)->send($method, $url);
            }

            return $method === 'GET'
                ? $request->get($url, $data)
                : $request->send($method, $url, ['json' => $data === [] ? new \stdClass : $data]);
        } catch (HttpConnectionException $e) {
            throw new ConnectionException('Could not reach Ms IT Xpress: '.$e->getMessage(), previous: $e);
        }
    }

    public function throwIfFailed(Response $response): void
    {
        if ($response->failed()) {
            throw GatewayException::fromResponse($response);
        }
    }

    public static function idempotencyKey(): string
    {
        return (string) Str::uuid();
    }

    private function request(bool $auth, ?string $idempotencyKey, bool $safeToRetry): PendingRequest
    {
        $request = $this->http->acceptJson()
            ->timeout((int) ($this->config['timeout'] ?? 30))
            ->withUserAgent('msitxpress-gateway-laravel/1')
            ->retry(
                max(1, 1 + (int) ($this->config['retries'] ?? 0)),
                static fn (int $attempt) => $attempt * 300,
                // 503 means the upstream refused before charging; a dropped connection may have been charged.
                static fn (\Throwable $e) => ($e instanceof HttpConnectionException && $safeToRetry)
                    || ($e instanceof \Illuminate\Http\Client\RequestException && $e->response->status() === 503),
                throw: false,
            );

        if ($auth) {
            $key = (string) ($this->config['key'] ?? '');

            if ($key === '') {
                throw new ConfigurationException('Set MSITXPRESS_API_KEY in your .env (create a key at portal.msitxpress.com).');
            }

            $request = $request->withToken($key);
        }

        return $idempotencyKey !== null ? $request->withHeaders(['Idempotency-Key' => $idempotencyKey]) : $request;
    }
}
