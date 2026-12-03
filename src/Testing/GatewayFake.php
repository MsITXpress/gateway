<?php

namespace MsITXpress\Gateway\Testing;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Str;
use MsITXpress\Gateway\Http\Client;
use PHPUnit\Framework\Assert;

/**
 * XpressGateway::fake() in your tests: nothing reaches Ms IT Xpress, every call gets
 * a canned success (or what you pass), and you can assert what was sent.
 *
 *   XpressGateway::fake(['otp/verify' => ['verified' => false]]);
 *   XpressGateway::assertSmsSent(fn (array $sms) => $sms['to'] === '01711000000');
 */
class GatewayFake
{
    /** @param array<string, array|\Closure|\GuzzleHttp\Promise\PromiseInterface> $responses path pattern => body */
    public function __construct(private readonly Factory $http, private readonly Client $client, private readonly array $responses = [])
    {
        $this->http->fake(fn (Request $request) => $this->respond($request));
    }

    public function assertSent(string $path, ?callable $callback = null): void
    {
        Assert::assertNotEmpty($this->sent($path, $callback), "No Ms IT Xpress request to [{$path}] matched.");
    }

    public function assertNotSent(string $path, ?callable $callback = null): void
    {
        Assert::assertEmpty($this->sent($path, $callback), "An unexpected Ms IT Xpress request to [{$path}] was sent.");
    }

    public function assertNothingSent(): void
    {
        Assert::assertEmpty($this->sent('*'), 'Ms IT Xpress requests were sent.');
    }

    /** @param callable(array): bool|null $callback gets ['to' => ..., 'message' => ..., 'sender_id' => ...] */
    public function assertSmsSent(?callable $callback = null): void
    {
        $this->assertSent('messages', $callback);
    }

    public function assertSmsSentTimes(int $times): void
    {
        Assert::assertCount($times, $this->sent('messages'));
    }

    public function assertOtpSent(?string $to = null): void
    {
        $this->assertSent('otp/send', $to === null ? null : static fn (array $data) => ($data['to'] ?? null) === $to);
    }

    /** @return list<array> request bodies (query for GET) of the matching calls */
    public function sent(string $path, ?callable $callback = null): array
    {
        return collect($this->http->recorded())
            ->map(fn (array $pair) => $pair[0])
            ->filter(fn (Request $r) => ($p = $this->path($r)) !== null && Str::is($path, $p))
            ->map(static fn (Request $r) => $r->method() === 'GET' ? self::query($r) : (array) $r->data())
            ->filter(static fn (array $data) => $callback === null || $callback($data))
            ->values()
            ->all();
    }

    private function respond(Request $request): mixed
    {
        $path = $this->path($request);

        if ($path === null) {
            return null;
        }

        foreach ($this->responses as $pattern => $response) {
            if (Str::is($pattern, $path)) {
                return is_array($response) ? $this->http->response($response) : value($response, $request);
            }
        }

        return $this->http->response(...$this->default($path, $request));
    }

    /** The path after /api/v1, or null when the request is not for us. */
    private function path(Request $request): ?string
    {
        $url = strtok($request->url(), '?');

        foreach ($this->client->baseUrls() as $base) {
            if (str_starts_with($url, $base.'/')) {
                return substr($url, strlen($base) + 1);
            }
        }

        return null;
    }

    /** @return array{0: mixed, 1?: int, 2?: array} */
    private function default(string $path, Request $request): array
    {
        $data = (array) $request->data();
        $id = static fn (string $prefix) => $prefix.'_fake_'.Str::lower(Str::random(10));

        return match (true) {
            $path === 'messages' => [[
                'batch_id' => $id('bat'), 'status' => 'queued', 'recipients' => count((array) ($data['to'] ?? [])), 'parts_per_message' => 1,
                'encoding' => 'gsm7', 'cost' => 0.0, 'currency' => 'BDT', 'invalid' => [],
                'messages' => array_map(static fn ($to) => ['id' => $id('sms'), 'to' => $to], (array) ($data['to'] ?? [])),
            ]],
            Str::is('messages/*', $path) => [['id' => Str::after($path, 'messages/'), 'status' => 'delivered', 'cost' => 0.0, 'currency' => 'BDT']],
            $path === 'otp/send' => [['otp_id' => $id('otp'), 'message_id' => $id('sms'), 'expires_at' => now()->addMinutes(5)->toIso8601String(), 'code' => '123456']],
            $path === 'otp/verify' => [['verified' => true]],
            $path === 'chat/completions' => [['id' => 'chatcmpl_fake', 'object' => 'chat.completion', 'model' => $data['model'] ?? 'fake',
                'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => 'This is a fake reply.'], 'finish_reason' => 'stop']],
                'usage' => ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0]]],
            $path === 'responses' => [['id' => 'resp_fake', 'object' => 'response', 'status' => 'completed', 'output_text' => 'This is a fake reply.',
                'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'output_text', 'text' => 'This is a fake reply.']]]]]],
            $path === 'content' => [['id' => $id('req'), 'type' => $data['type'] ?? 'caption', 'variants' => ['This is fake content.'], 'cached' => false]],
            $path === 'balance' => [['balance' => 1000.0, 'currency' => 'BDT', 'low_balance' => false, 'services' => []]],
            default => [[]],
        };
    }

    private static function query(Request $request): array
    {
        parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

        return $query;
    }
}
