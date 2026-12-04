<?php

namespace Sudip\SmsGateway\Drivers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Sudip\SmsGateway\Contracts\SmsInterface;

/**
 * SSL Wireless SMS Plus (API v3). Answers status SUCCESS when the SMS is accepted.
 */
class SslWireless implements SmsInterface
{
    public function send(array $credentials, string $phone, string $message): array
    {
        $url = config('sms-gateway.gateways.ssl_wireless.url');

        $response = Http::timeout(config('sms-gateway.timeout'))->post($url, [
            'api_token' => $credentials['api_token'],
            'sid' => $credentials['sender_id'],
            'msisdn' => $phone,
            'sms' => $message,
            // The gateway's id for this SMS; it must be unique.
            'csms_id' => Str::random(20),
        ])->throw();

        return [
            'success' => $response->json('status') === 'SUCCESS',
            'message' => (string) $response->json('error_message'),
            'response' => $response->json(),
        ];
    }
}
