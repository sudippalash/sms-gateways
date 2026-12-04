<?php

namespace Sudip\SmsGateway\Contracts;

/**
 * One gateway's send API. To add a gateway, write a class like this and add
 * its entry (with the class as "driver") to config/sms-gateway.php.
 */
interface SmsInterface
{
    /**
     * May throw when the gateway can't be reached; that counts as not sent.
     *
     * @param  array<string, string>  $credentials  The gateway's fields in config/sms-gateway.php.
     * @param  string  $phone  Digits with the country code, e.g. 8801712345678.
     * @return array{success: bool, message: string, response: ?array} Whether the gateway accepted the SMS, its message ('' when it has none) and its whole answer.
     */
    public function send(array $credentials, string $phone, string $message): array;
}
