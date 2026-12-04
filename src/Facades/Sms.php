<?php

namespace Sudip\SmsGateway\Facades;

use Illuminate\Support\Facades\Facade;
use Sudip\SmsGateway\Contracts\SmsInterface;
use Sudip\SmsGateway\SmsManager;

/**
 * @method static array gateways()
 * @method static SmsInterface driver(string $gateway)
 * @method static array send(string $gateway, array $credentials, string $phone, string $message)
 * @method static string normalisePhone(string $phone)
 *
 * @see SmsManager
 */
class Sms extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SmsManager::class;
    }
}
