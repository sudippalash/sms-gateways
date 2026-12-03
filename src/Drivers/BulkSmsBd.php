<?php

namespace Sudip\SmsGateway\Drivers;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Sudip\SmsGateway\Contracts\SmsInterface;

/**
 * BulkSMSBD (bulksmsbd.net). Answers response_code 202 when the SMS is accepted.
 */
class BulkSmsBd implements SmsInterface
{
    public function send(array $credentials, string $phone, string $message): void
    {
        $url = config('sms-gateway.gateways.bulksmsbd.url');

        $response = Http::timeout(config('sms-gateway.timeout'))->asForm()->post($url, [
            'api_key' => $credentials['api_key'],
            'senderid' => $credentials['sender_id'],
            'type' => 'text',
            'number' => $phone,
            'message' => $message,
        ])->throw();

        // The code can come as a number or a string.
        if (! in_array($response->json('response_code'), [202, '202'], true)) {
            throw new RuntimeException('BulkSMSBD refused the SMS: '.$response->body());
        }
    }
}
