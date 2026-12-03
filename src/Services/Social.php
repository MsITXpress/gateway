<?php

namespace MsITXpress\Gateway\Services;

use Illuminate\Http\Client\Response;
use MsITXpress\Gateway\Http\Client;

/**
 * Facebook, Instagram and WhatsApp through our Meta app: page tokens stay with
 * us, your app calls the Graph API through connections()->graph().
 *
 * Flow: endpoint() once, connect() to get a link for the page owner, then
 * use connections(). Meta events arrive as signed POSTs on your webhook_url.
 */
class Social
{
    public function __construct(private readonly Client $client) {}

    /** Public price list; no key needed. */
    public function plans(): array
    {
        return $this->client->json('social', 'GET', 'plans', auth: false);
    }

    /**
     * Register (or update) where we send your events and where the owner lands after connecting.
     * The secret signs the webhooks; it is returned only when created or rotated.
     *
     * @return array{id: string, name: string, secret: ?string}
     */
    public function endpoint(string $name, string $webhookUrl, string $returnUrl, bool $rotateSecret = false): array
    {
        return $this->client->json('social', 'PUT', 'endpoint', [
            'name' => $name,
            'webhook_url' => $webhookUrl,
            'return_url' => $returnUrl,
            'rotate_secret' => $rotateSecret,
        ], safeToRetry: ! $rotateSecret);
    }

    /**
     * A link the page owner opens to log in with Facebook and pick pages. Needs a live key.
     *
     * @return array{token: string, url: string}
     */
    public function connect(string $endpointId, bool $posting = false, bool $ads = false): array
    {
        return $this->client->json('social', 'POST', 'connect', ['endpoint' => $endpointId, 'posting' => $posting, 'ads' => $ads]);
    }

    /** Pages the owner can pick, for building your own picker. */
    public function pages(string $token): array
    {
        return $this->client->json('social', 'GET', 'connect/'.rawurlencode($token).'/pages');
    }

    /** @param list<string> $pageIds */
    public function choosePages(string $token, array $pageIds, bool $instagram = true): array
    {
        return $this->client->json('social', 'POST', 'connect/'.rawurlencode($token).'/pages', ['pages' => array_values($pageIds), 'instagram' => $instagram]);
    }

    public function connections(): array
    {
        return $this->client->json('social', 'GET', 'connections');
    }

    public function disconnect(string $connectionId): array
    {
        return $this->client->json('social', 'DELETE', 'connections/'.rawurlencode($connectionId), safeToRetry: true);
    }

    /**
     * Call the Graph API as the page, e.g. graph($id, 'POST', 'me/messages', [...]).
     *
     * @param  'GET'|'POST'|'DELETE'  $method
     * @param  bool  $bot  true for a message your bot wrote (counted against the plan)
     * @param  string|null  $reference  your id for this call, shown in usage
     */
    public function graph(string $connectionId, string $method, string $path, array $data = [], bool $bot = false, ?string $reference = null): array
    {
        return $this->client->json('social', 'POST', 'connections/'.rawurlencode($connectionId).'/graph', array_filter([
            'method' => strtoupper($method),
            'path' => $path,
            'data' => $data ?: null,
            'bot' => $bot,
            'reference' => $reference,
        ], static fn ($v) => $v !== null));
    }

    /** Download a photo, voice note or file a customer sent. */
    public function media(string $connectionId, string $mediaId): Response
    {
        $response = $this->client->send('social', 'GET', 'connections/'.rawurlencode($connectionId).'/media/'.rawurlencode($mediaId));
        $this->client->throwIfFailed($response);

        return $response;
    }

    /** Current plan, trial, balance and prices. */
    public function billing(): array
    {
        return $this->client->json('social', 'GET', 'billing');
    }

    public function quote(string $plan, int $days, bool $aiPack = false): array
    {
        return $this->client->json('social', 'GET', 'billing/quote', ['plan' => $plan, 'days' => $days, 'ai_pack' => $aiPack ? 1 : 0]);
    }

    /** Buy or extend a plan from the wallet. The same key never charges twice. */
    public function subscribe(string $plan, int $days, bool $aiPack = false, ?string $idempotencyKey = null): array
    {
        return $this->client->json('social', 'POST', 'billing/subscription', ['plan' => $plan, 'days' => $days, 'ai_pack' => $aiPack],
            idempotencyKey: $idempotencyKey ?? Client::idempotencyKey());
    }

    public function startTrial(): array
    {
        return $this->client->json('social', 'POST', 'billing/trial', safeToRetry: true);
    }

    public function autoRenew(bool $on): array
    {
        return $this->client->json('social', 'PATCH', 'billing/subscription', ['auto_renew' => $on], safeToRetry: true);
    }

    /** Pay per message once the plan's messages run out. */
    public function payAsYouGo(bool $on): array
    {
        return $this->client->json('social', 'PUT', 'billing/payg', ['enabled' => $on], safeToRetry: true);
    }
}
