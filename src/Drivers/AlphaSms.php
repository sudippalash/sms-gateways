<?php

namespace Sudip\SmsGateway\Drivers;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Sudip\SmsGateway\Contracts\SmsInterface;

/**
 * Alpha SMS (sms.net.bd). Needs only an API key. Answers error 0 when the SMS is accepted.
 */
class AlphaSms implements SmsInterface
{
    public function send(array $credentials, string $phone, string $message): void
    {
        $url = config('sms-gateway.gateways.alpha_sms.url');

        $response = Http::timeout(config('sms-gateway.timeout'))->asForm()->post($url, [
            'api_key' => $credentials['api_key'],
            'to' => $phone,
            'msg' => $message,
        ])->throw();

        // The code can come as a number or a string. A missing code is not a success.
        if (! in_array($response->json('error'), [0, '0'], true)) {
            throw new RuntimeException('Alpha SMS refused the SMS: '.$response->body());
        }
    }
}
