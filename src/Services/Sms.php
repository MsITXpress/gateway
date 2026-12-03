<?php

namespace MsITXpress\Gateway\Services;

use MsITXpress\Gateway\Http\Client;

class Sms
{
    public function __construct(private readonly Client $client, private readonly ?string $senderId = null) {}

    /**
     * Queue one message to one or more numbers. Charged per part per number.
     *
     * @param  string|list<string>  $to  01XXXXXXXXX, 8801XXXXXXXXX or +8801XXXXXXXXX
     * @param  string|null  $idempotencyKey  same key = same batch, never sent twice
     * @return array{batch_id: string, status: string, recipients: int, parts_per_message: int, encoding: string, cost: float, currency: string, invalid: list<string>, messages: list<array{id: string, to: string}>}
     */
    public function send(string|array $to, string $message, ?string $senderId = null, ?string $idempotencyKey = null): array
    {
        return $this->client->json('sms', 'POST', 'messages', array_filter([
            'to' => $to,
            'message' => $message,
            'sender_id' => $senderId ?? $this->senderId,
        ], static fn ($v) => $v !== null && $v !== ''), idempotencyKey: $idempotencyKey ?? Client::idempotencyKey());
    }

    /** Delivery status of one message (id from send()['messages'][n]['id']). */
    public function status(string $id): array
    {
        return $this->client->json('sms', 'GET', 'messages/'.rawurlencode($id));
    }
}
