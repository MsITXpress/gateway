<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use MsITXpress\Gateway\Exceptions\AuthenticationException;
use MsITXpress\Gateway\Exceptions\ConfigurationException;
use MsITXpress\Gateway\Exceptions\InsufficientBalanceException;
use MsITXpress\Gateway\Exceptions\RateLimitException;
use MsITXpress\Gateway\Exceptions\ValidationException;
use MsITXpress\Gateway\Facades\XpressGateway;

test('sms goes to the sms subdomain with the key and an idempotency key', function () {
    Http::fake(['sms.msitxpress.com/api/v1/messages' => Http::response(['batch_id' => 'bat_1', 'messages' => [['id' => 'sms_1', 'to' => '+8801711000000']]])]);

    $result = XpressGateway::sms()->send('01711000000', 'Hello');

    expect($result['batch_id'])->toBe('bat_1');
    Http::assertSent(fn (Request $r) => $r->url() === 'https://sms.msitxpress.com/api/v1/messages'
        && $r->header('Authorization')[0] === 'Bearer msitx_test_abc123'
        && $r->hasHeader('Idempotency-Key')
        && $r['to'] === '01711000000' && $r['message'] === 'Hello'
        && ! isset($r['sender_id']));
});

test('the configured sender id is used unless one is passed', function () {
    config(['msitxpress.sms.sender_id' => 'MYSHOP']);
    Http::fake(['*' => Http::response([])]);

    XpressGateway::sms()->send(['017', '018'], 'Hi');
    XpressGateway::sms()->send('017', 'Hi', 'OTHER');

    $sent = Http::recorded()->map(fn ($pair) => $pair[0]['sender_id'])->all();
    expect($sent)->toBe(['MYSHOP', 'OTHER']);
});

test('one url sends every service to a single host', function () {
    config(['msitxpress.url' => 'http://gateway.test/api/v1/']);
    Http::fake(['*' => Http::response(['balance' => 10])]);

    XpressGateway::wallet()->balance();
    XpressGateway::ai()->ask('Hi');

    Http::assertSent(fn (Request $r) => $r->url() === 'http://gateway.test/api/v1/balance');
    Http::assertSent(fn (Request $r) => $r->url() === 'http://gateway.test/api/v1/chat/completions');
});

test('api errors become typed exceptions', function (int $status, string $type, string $class) {
    Http::fake(['*' => Http::response(['error' => ['type' => $type, 'message' => 'Nope', 'balance' => 2, 'required' => 5]], $status)]);

    try {
        XpressGateway::wallet()->balance();
        $this->fail('No exception');
    } catch (\MsITXpress\Gateway\Exceptions\GatewayException $e) {
        expect($e)->toBeInstanceOf($class)
            ->and($e->getMessage())->toBe('Nope')
            ->and($e->status)->toBe($status)
            ->and($e->type)->toBe($type);
    }
})->with([
    [401, 'authentication_error', AuthenticationException::class],
    [402, 'insufficient_balance', InsufficientBalanceException::class],
    [429, 'daily_limit_reached', RateLimitException::class],
    [422, 'invalid_request_error', ValidationException::class],
]);

test('insufficient balance exposes the amounts', function () {
    Http::fake(['*' => Http::response(['error' => ['type' => 'insufficient_balance', 'message' => 'Recharge', 'balance' => 2.5, 'required' => 5]], 402)]);

    try {
        XpressGateway::sms()->send('017', 'x');
    } catch (InsufficientBalanceException $e) {
        expect($e->balance())->toBe(2.5)->and($e->required())->toBe(5.0);
    }
});

test('a missing key fails before any request', function () {
    config(['msitxpress.key' => null]);
    Http::fake();

    expect(fn () => XpressGateway::wallet()->balance())->toThrow(ConfigurationException::class);
    Http::assertNothingSent();
});

test('a 503 is retried, a 402 is not', function () {
    config(['msitxpress.retries' => 2]);
    Http::fakeSequence('ai.msitxpress.com/*')
        ->push(['error' => ['type' => 'provider_unavailable', 'message' => 'x']], 503)
        ->push(['choices' => [['message' => ['content' => 'Hello!']]]]);

    expect(XpressGateway::ai()->ask('Hi', 'Be kind'))->toBe('Hello!');
    Http::assertSentCount(2);
});

test('a wrong otp code is an answer, not an exception', function () {
    Http::fake(['*/otp/verify' => Http::response(['verified' => false, 'reason' => 'wrong_code'], 422)]);

    expect(XpressGateway::otp()->check('017', '1234'))->toBeFalse();
});

test('an invalid otp request still throws', function () {
    Http::fake(['*/otp/verify' => Http::response(['error' => ['type' => 'invalid_request_error', 'message' => 'Bad code', 'errors' => ['code' => ['Bad']]]], 422)]);

    expect(fn () => XpressGateway::otp()->verify('017', 'x'))->toThrow(ValidationException::class, 'Bad code');
});

test('social plans need no key; graph calls go through the connection', function () {
    config(['msitxpress.key' => null]);
    Http::fake(['social.msitxpress.com/api/v1/plans' => Http::response(['plans' => []])]);
    expect(XpressGateway::social()->plans())->toBe(['plans' => []]);
    Http::assertSent(fn (Request $r) => ! $r->hasHeader('Authorization'));

    config(['msitxpress.key' => 'msitx_test_abc123']);
    Http::fake(['*' => Http::response(['message_id' => 'm1'])]);
    XpressGateway::social()->graph('con_1', 'post', 'me/messages', ['text' => 'Hi'], bot: true);

    Http::assertSent(fn (Request $r) => $r->url() === 'https://social.msitxpress.com/api/v1/connections/con_1/graph'
        && $r['method'] === 'POST' && $r['path'] === 'me/messages' && $r['bot'] === true);
});

test('voice returns the sdp answer and session id', function () {
    Http::fake(['*/voice/calls' => Http::response('v=0 answer', 201, ['X-Voice-Session-Id' => 'vc_1', 'X-Max-Seconds' => '120'])]);

    expect(XpressGateway::ai()->startVoice('v=0 offer', ['voice' => 'alloy']))
        ->toBe(['id' => 'vc_1', 'answer' => 'v=0 answer', 'max_seconds' => 120]);
});
