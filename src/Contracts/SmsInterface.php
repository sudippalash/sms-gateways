<?php

namespace Sudip\SmsGateway\Contracts;

/**
 * One gateway's send API. To add a gateway, write a class like this and add
 * its entry (with the class as "driver") to config/sms-gateway.php.
 */
interface SmsInterface
{
    /**
     * Throws when the gateway doesn't accept the SMS.
     *
     * @param  array<string, string>  $credentials  The gateway's fields in config/sms-gateway.php.
     * @param  string  $phone  Digits with the country code, e.g. 8801712345678.
     */
    public function send(array $credentials, string $phone, string $message): void;
}
