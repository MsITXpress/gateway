<?php

namespace MsITXpress\Gateway\Services;

use MsITXpress\Gateway\Exceptions\ValidationException;
use MsITXpress\Gateway\Http\Client;

/** One-time codes by SMS. We make, send and check the code; you never store it. */
class Otp
{
    public function __construct(private readonly Client $client) {}

    /**
     * @param  string|null  $brand  shown in the SMS, e.g. your shop name
     * @return array{otp_id: string, message_id: string, expires_at: string, code?: string} code only with a test key
     */
    public function send(string $to, ?string $brand = null, ?string $idempotencyKey = null): array
    {
        return $this->client->json('sms', 'POST', 'otp/send', array_filter(['to' => $to, 'brand' => $brand]),
            idempotencyKey: $idempotencyKey ?? Client::idempotencyKey());
    }

    /** @return array{verified: bool} plus a reason when it is false */
    public function verify(string $to, string $code, ?string $otpId = null): array
    {
        $result = $this->client->json('sms', 'POST', 'otp/verify', array_filter(['to' => $to, 'code' => $code, 'otp_id' => $otpId]), accept: [422]);

        if (! array_key_exists('verified', $result)) {
            // A 422 that is a validation error, not a wrong code.
            throw new ValidationException(
                (string) ($result['error']['message'] ?? 'Invalid input.'), 422, (string) ($result['error']['type'] ?? 'invalid_request_error'),
                array_diff_key((array) ($result['error'] ?? []), ['type' => 1, 'message' => 1]),
            );
        }

        return $result;
    }

    public function check(string $to, string $code, ?string $otpId = null): bool
    {
        return (bool) $this->verify($to, $code, $otpId)['verified'];
    }
}
