<?php

namespace MsITXpress\Gateway\Exceptions;

use Illuminate\Http\Client\Response;

/**
 * An error answered by the API: {"error": {"type": "...", "message": "...", ...}}.
 * Catch this to handle every API error, or a subclass for one kind.
 */
class GatewayException extends MsITXpressException
{
    /** @param array<string, mixed> $context */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly string $type = 'error',
        public readonly array $context = [],
        public readonly ?string $requestId = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function fromResponse(Response $response): self
    {
        $error = (array) ($response->json('error') ?? []);
        $status = $response->status();
        $type = (string) ($error['type'] ?? 'http_error');
        $message = (string) ($error['message'] ?? ($response->reason() ?: 'Request failed.'));
        $context = array_diff_key($error, ['type' => true, 'message' => true]);
        $requestId = $response->header('X-Request-Id') ?: null;

        $class = match (true) {
            $status === 401 => AuthenticationException::class,
            $status === 402 => InsufficientBalanceException::class,
            $status === 403 => PermissionDeniedException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 422 => ValidationException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ServerException::class,
            default => self::class,
        };

        return new $class($message, $status, $type, $context, $requestId);
    }
}
