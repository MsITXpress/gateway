<?php

namespace MsITXpress\Gateway;

use Illuminate\Http\Client\Factory;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use MsITXpress\Gateway\Http\Client;
use MsITXpress\Gateway\Notifications\SmsChannel;
use MsITXpress\Gateway\Webhooks\VerifyWebhookSignature;

class GatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/msitxpress.php', 'msitxpress');

        // Not singletons: config changes (and Http::fake) apply to the next call.
        $this->app->bind(Client::class, fn ($app) => new Client($app->make(Factory::class), (array) $app['config']['msitxpress']));
        $this->app->bind(Gateway::class, fn ($app) => new Gateway($app->make(Client::class), (array) $app['config']['msitxpress']));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/msitxpress.php' => config_path('msitxpress.php')], 'msitxpress-config');
        }

        $this->callAfterResolving(ChannelManager::class, static function (ChannelManager $channels, $app) {
            $channels->extend('msitxpress', static fn () => $app->make(SmsChannel::class));
        });

        $this->callAfterResolving(Router::class, static function (Router $router) {
            $router->aliasMiddleware('msitxpress.webhook', VerifyWebhookSignature::class);
        });
    }
}
