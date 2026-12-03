<?php

namespace MsITXpress\Gateway\Services;

use MsITXpress\Gateway\Http\Client;

/** Balance, usage and recharges. Amounts are in BDT. */
class Wallet
{
    public function __construct(private readonly Client $client) {}

    /** @return array{balance: float, currency: string, low_balance: bool, services: array} */
    public function balance(): array
    {
        return $this->client->json('account', 'GET', 'balance');
    }

    /**
     * Daily usage. Dates as Y-m-d; service is ai, sms or social.
     */
    public function usage(?string $from = null, ?string $to = null, ?string $service = null): array
    {
        return $this->client->json('account', 'GET', 'usage', array_filter(['from' => $from, 'to' => $to, 'service' => $service]));
    }

    /** @return array{data: list<array>, meta: array{current_page: int, last_page: int, total: int}} */
    public function transactions(int $page = 1, int $perPage = 25): array
    {
        return $this->client->json('account', 'GET', 'wallet/transactions', ['page' => $page, 'per_page' => $perPage]);
    }

    /** One transaction with what a voucher needs. */
    public function transaction(string $id): array
    {
        return $this->client->json('account', 'GET', 'wallet/transactions/'.rawurlencode($id));
    }

    /** Where to send money for a manual recharge (bKash, Nagad...), with the limits. */
    public function rechargeMethods(): array
    {
        return $this->client->json('account', 'GET', 'recharge/methods');
    }

    public function recharges(): array
    {
        return $this->client->json('account', 'GET', 'recharges');
    }

    /**
     * Report a manual payment for review; the wallet is credited once we confirm it.
     *
     * @return array{id: string, status: string}
     */
    public function recharge(string $gateway, float $amount, string $senderNumber, string $transactionId): array
    {
        return $this->client->json('account', 'POST', 'recharges', [
            'gateway' => $gateway,
            'amount' => $amount,
            'sender_number' => $senderNumber,
            'gateway_txn_id' => $transactionId,
        ]);
    }
}
