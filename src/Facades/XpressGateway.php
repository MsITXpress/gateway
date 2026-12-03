<?php

namespace MsITXpress\Gateway\Facades;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Facade;
use MsITXpress\Gateway\Gateway as GatewayManager;
use MsITXpress\Gateway\Http\Client;
use MsITXpress\Gateway\Testing\GatewayFake;

/**
 * @method static \MsITXpress\Gateway\Services\Sms sms()
 * @method static \MsITXpress\Gateway\Services\Otp otp()
 * @method static \MsITXpress\Gateway\Services\Ai ai()
 * @method static \MsITXpress\Gateway\Services\Wallet wallet()
 * @method static \MsITXpress\Gateway\Services\Social social()
 * @method static \MsITXpress\Gateway\Webhooks\Webhook webhook()
 * @method static void assertSent(string $path, ?callable $callback = null)
 * @method static void assertNotSent(string $path, ?callable $callback = null)
 * @method static void assertNothingSent()
 * @method static void assertSmsSent(?callable $callback = null)
 * @method static void assertSmsSentTimes(int $times)
 * @method static void assertOtpSent(?string $to = null)
 *
 * @see GatewayManager
 */
class XpressGateway extends Facade
{
    // Resolved fresh each call, so config changes and Http::fake() always apply.
    protected static $cached = false;

    private static ?GatewayFake $fake = null;

    /** @param array<string, mixed> $responses path pattern => body, e.g. ['otp/verify' => ['verified' => false]] */
    public static function fake(array $responses = []): GatewayFake
    {
        // Tests need no real key; nothing leaves the app.
        config(['msitxpress.key' => config('msitxpress.key') ?: 'msitx_test_fake']);

        return self::$fake = new GatewayFake(app(Factory::class), app(Client::class), $responses);
    }

    public static function __callStatic($method, $args)
    {
        if (self::$fake && str_starts_with($method, 'assert')) {
            return self::$fake->{$method}(...$args);
        }

        return parent::__callStatic($method, $args);
    }

    public static function clearResolvedInstances(): void
    {
        self::$fake = null;
        parent::clearResolvedInstances();
    }

    protected static function getFacadeAccessor(): string
    {
        return GatewayManager::class;
    }
}
