<?php

namespace MsITXpress\Gateway;

use MsITXpress\Gateway\Http\Client;
use MsITXpress\Gateway\Services\Ai;
use MsITXpress\Gateway\Services\Otp;
use MsITXpress\Gateway\Services\Sms;
use MsITXpress\Gateway\Services\Social;
use MsITXpress\Gateway\Services\Wallet;
use MsITXpress\Gateway\Webhooks\Webhook;

class Gateway
{
    /** @param array<string, mixed> $config */
    public function __construct(private readonly Client $client, private readonly array $config) {}

    public function sms(): Sms
    {
        return new Sms($this->client, $this->config['sms']['sender_id'] ?? null);
    }

    public function otp(): Otp
    {
        return new Otp($this->client);
    }

    public function ai(): Ai
    {
        return new Ai($this->client, (string) ($this->config['ai']['model'] ?? 'gpt-4.1-mini'));
    }

    public function wallet(): Wallet
    {
        return new Wallet($this->client);
    }

    public function social(): Social
    {
        return new Social($this->client);
    }

    public function webhook(): Webhook
    {
        return new Webhook((string) ($this->config['social']['webhook_secret'] ?? ''));
    }

    public function client(): Client
    {
        return $this->client;
    }
}
