<?php

namespace MsITXpress\Gateway\Webhooks;

use Illuminate\Http\Request;

/**
 * Social events we forward to your webhook_url are signed like Meta's:
 * X-Hub-Signature-256: sha256=HMAC-SHA256(raw body, endpoint secret).
 * X-Msx-Event carries the event id (use it to ignore a redelivery).
 */
class Webhook
{
    public function __construct(private readonly string $secret) {}

    public function verify(string $payload, ?string $signature): bool
    {
        if ($this->secret === '' || ! $signature || ! str_starts_with($signature, 'sha256=')) {
            return false;
        }

        return hash_equals('sha256='.hash_hmac('sha256', $payload, $this->secret), $signature);
    }

    public function verifyRequest(Request $request): bool
    {
        return $this->verify($request->getContent(), $request->header('X-Hub-Signature-256'));
    }

    public static function eventId(Request $request): ?string
    {
        return $request->header('X-Msx-Event') ?: null;
    }
}
