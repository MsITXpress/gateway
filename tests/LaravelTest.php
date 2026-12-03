<?php

use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use MsITXpress\Gateway\Facades\XpressGateway;
use MsITXpress\Gateway\Notifications\SmsMessage;

class OrderShipped extends Notification
{
    public function via($notifiable): array
    {
        return ['msitxpress'];
    }

    public function toMsitxpress($notifiable): SmsMessage
    {
        return SmsMessage::create('Your order is on the way')->from('MYSHOP');
    }
}

class Customer
{
    use Notifiable;

    public string $phone = '01711000000';
}

test('the notification channel sends the sms', function () {
    XpressGateway::fake();

    (new Customer)->notify(new OrderShipped);

    XpressGateway::assertSmsSent(fn (array $sms) => $sms['to'] === '01711000000'
        && $sms['message'] === 'Your order is on the way' && $sms['sender_id'] === 'MYSHOP');
    XpressGateway::assertSmsSentTimes(1);
});

test('the fake answers with defaults or what you give it', function () {
    config(['msitxpress.key' => null]);
    XpressGateway::fake(['otp/verify' => ['verified' => false]]);

    expect(XpressGateway::otp()->send('017')['code'])->toBe('123456')
        ->and(XpressGateway::otp()->check('017', '000000'))->toBeFalse()
        ->and(XpressGateway::ai()->ask('Hi'))->toBe('This is a fake reply.')
        ->and(XpressGateway::wallet()->balance()['balance'])->toEqual(1000);

    XpressGateway::assertOtpSent('017');
    XpressGateway::assertNotSent('messages');
});

test('the webhook middleware accepts only our signature', function () {
    config(['msitxpress.social.webhook_secret' => 'whsec']);
    Route::post('/hook', fn (Request $r) => 'ok')->middleware('msitxpress.webhook');
    $body = '{"object":"page"}';

    $this->call('POST', '/hook', [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'whsec'), 'CONTENT_TYPE' => 'application/json'], $body)
        ->assertOk();
    $this->call('POST', '/hook', [], [], [], ['HTTP_X_HUB_SIGNATURE_256' => 'sha256=forged', 'CONTENT_TYPE' => 'application/json'], $body)
        ->assertForbidden();
});

test('no secret configured refuses every webhook', function () {
    expect(XpressGateway::webhook()->verify('{}', 'sha256='.hash_hmac('sha256', '{}', '')))->toBeFalse();
});
