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

        if ($response->json('error') !== 0) {
            throw new RuntimeException('Alpha SMS refused the SMS: '.$response->body());
        }
    }
}
