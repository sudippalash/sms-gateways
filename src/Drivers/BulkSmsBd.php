<?php

namespace Sudip\SmsGateway\Drivers;

use Illuminate\Support\Facades\Http;
use Sudip\SmsGateway\Contracts\SmsInterface;

/**
 * BulkSMSBD (bulksmsbd.net). Answers response_code 202 when the SMS is accepted.
 */
class BulkSmsBd implements SmsInterface
{
    public function send(array $credentials, string $phone, string $message): array
    {
        $url = config('sms-gateway.gateways.bulksmsbd.url');

        $response = Http::timeout(config('sms-gateway.timeout'))->asForm()->post($url, [
            'api_key' => $credentials['api_key'],
            'senderid' => $credentials['sender_id'],
            'type' => 'text',
            'number' => $phone,
            'message' => $message,
        ])->throw();

        return [
            // The code can come as a number or a string.
            'success' => in_array($response->json('response_code'), [202, '202'], true),
            'message' => (string) ($response->json('success_message') ?: $response->json('error_message')),
            'response' => $response->json(),
        ];
    }
}
