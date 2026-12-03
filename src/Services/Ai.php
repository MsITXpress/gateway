<?php

namespace MsITXpress\Gateway\Services;

use MsITXpress\Gateway\Http\Client;

/** AI on your wallet. Request and response shapes follow OpenAI's, so existing code ports easily. */
class Ai
{
    public function __construct(private readonly Client $client, private readonly string $model) {}

    /**
     * Ask once and get the reply text.
     */
    public function ask(string $prompt, ?string $system = null, array $options = []): string
    {
        $messages = array_values(array_filter([
            $system !== null ? ['role' => 'system', 'content' => $system] : null,
            ['role' => 'user', 'content' => $prompt],
        ]));

        return (string) ($this->chat($messages, $options)['choices'][0]['message']['content'] ?? '');
    }

    /**
     * POST /chat/completions.
     *
     * @param  list<array{role: string, content: mixed}>  $messages
     * @param  array<string, mixed>  $options  model, max_tokens, temperature, tools...
     */
    public function chat(array $messages, array $options = []): array
    {
        return $this->client->json('ai', 'POST', 'chat/completions', ['model' => $this->model, ...$options, 'messages' => $messages]);
    }

    /**
     * POST /responses (the newer OpenAI shape). Streaming is not supported by this client.
     *
     * @param  string|array<int, mixed>  $input
     */
    public function responses(string|array $input, array $options = []): array
    {
        return $this->client->json('ai', 'POST', 'responses', ['model' => $this->model, ...$options, 'input' => $input, 'stream' => false]);
    }

    /**
     * Ready-made writing: caption, description, product_copy, seo_meta or rewrite.
     *
     * @param  array{language?: 'en'|'bn', tone?: string, max_words?: int, variants?: int}  $options
     * @return array{id: string, type: string, variants: list<string>}
     */
    public function content(string $type, string $input, array $options = []): array
    {
        return $this->client->json('ai', 'POST', 'content', ['type' => $type, 'input' => $input, ...$options]);
    }

    /**
     * Start an image job (it runs in the background); poll image($id) until status is completed.
     *
     * @param  array{size?: string, quality?: 'low'|'medium'|'high', n?: int}  $options
     */
    public function generateImage(string $prompt, array $options = []): array
    {
        return $this->client->json('ai', 'POST', 'images', ['prompt' => $prompt, ...$options]);
    }

    public function image(string $id): array
    {
        return $this->client->json('ai', 'GET', 'images/'.rawurlencode($id));
    }

    /**
     * Open a realtime voice call from the browser's WebRTC offer.
     *
     * @param  array<string, mixed>  $session
     * @return array{id: string, answer: string, max_seconds: int} answer is the SDP to hand back to the browser
     */
    public function startVoice(string $sdp, array $session, ?int $maxSeconds = null): array
    {
        $response = $this->client->send('ai', 'POST', 'voice/calls', array_filter([
            'sdp' => $sdp,
            'session' => json_encode($session, JSON_THROW_ON_ERROR),
            'max_seconds' => $maxSeconds,
        ], static fn ($v) => $v !== null));

        $this->client->throwIfFailed($response);

        return [
            'id' => (string) $response->header('X-Voice-Session-Id'),
            'answer' => $response->body(),
            'max_seconds' => (int) $response->header('X-Max-Seconds'),
        ];
    }

    /** Close a voice call with the seconds actually used; you pay for those only. */
    public function endVoice(string $id, int $usedSeconds): array
    {
        return $this->client->json('ai', 'POST', 'voice/calls/'.rawurlencode($id).'/end', ['used_seconds' => $usedSeconds], safeToRetry: true);
    }
}
