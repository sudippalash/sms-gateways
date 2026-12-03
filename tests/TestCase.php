<?php

namespace Sudip\SmsGateway\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Sudip\SmsGateway\SmsGatewayServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [SmsGatewayServiceProvider::class];
    }
}
