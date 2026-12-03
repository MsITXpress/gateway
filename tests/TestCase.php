<?php

namespace MsITXpress\Gateway\Tests;

use MsITXpress\Gateway\GatewayServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [GatewayServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Gateway' => \MsITXpress\Gateway\Facades\Gateway::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('msitxpress.key', 'msitx_test_abc123');
        $app['config']->set('msitxpress.retries', 0);
    }
}
