<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Sudip\SmsGateway\Contracts\SmsInterface;
use Sudip\SmsGateway\Exceptions\SmsException;
use Sudip\SmsGateway\Facades\Sms;

test('every gateway has a driver, a name and fields', function () {
    foreach (Sms::gateways() as $gateway => $settings) {
        expect(Sms::driver($gateway))->toBeInstanceOf(SmsInterface::class)
            ->and($settings['name'])->toBeString()
            ->and($settings['fields'])->not->toBeEmpty();
    }
});

test('an unknown gateway is refused', function () {
    Sms::send('unknown', [], '01712345678', 'Hello');
})->throws(InvalidArgumentException::class);

test('phone numbers are sent as digits with the country code', function (string $phone) {
    expect(Sms::normalisePhone($phone))->toBe('8801712345678');
})->with(['+8801712345678', '+880 1712-345678', '01712345678', '(017) 1234-5678', '008801712345678']);

test('an SMS is sent through BulkSMSBD', function () {
    Http::fake(['bulksmsbd.net/*' => Http::response(['response_code' => 202])]);

    Sms::send('bulksmsbd', ['api_key' => 'secret-key', 'sender_id' => '8809600000000'], '01712345678', 'Your code is 123456');

    Http::assertSent(fn (Request $request) => $request['api_key'] === 'secret-key'
        && $request['senderid'] === '8809600000000'
        && $request['number'] === '8801712345678'
        && $request['message'] === 'Your code is 123456');
});

test('an SMS is sent through SSL Wireless', function () {
    Http::fake(['smsplus.sslwireless.com/*' => Http::response(['status' => 'SUCCESS'])]);

    Sms::send('ssl_wireless', ['api_token' => 'secret-token', 'sender_id' => 'BRAND'], '01712345678', 'Hello');

    Http::assertSent(fn (Request $request) => $request['api_token'] === 'secret-token'
        && $request['sid'] === 'BRAND'
        && $request['msisdn'] === '8801712345678');
});

test('an SMS is sent through Alpha SMS', function () {
    Http::fake(['api.sms.net.bd/*' => Http::response(['error' => 0])]);

    Sms::send('alpha_sms', ['api_key' => 'secret-key'], '01712345678', 'Hello');

    Http::assertSent(fn (Request $request) => $request['api_key'] === 'secret-key' && $request['to'] === '8801712345678');
});

test('a missing credential is refused before anything is sent', function () {
    Http::fake();

    expect(fn () => Sms::send('bulksmsbd', ['api_key' => 'secret-key'], '01712345678', 'Hello'))
        ->toThrow(SmsException::class, 'sender_id');

    Http::assertNothingSent();
});

test('a refused SMS throws without the credentials in the message', function () {
    // The "/" is JSON-escaped in the response, so the key comes back as "secret\/key".
    Http::fake(['*' => Http::response(['response_code' => 1002, 'error_message' => 'key secret/key is wrong'])]);

    try {
        Sms::send('bulksmsbd', ['api_key' => 'secret/key', 'sender_id' => '8809600000000'], '01712345678', 'Hello');
        $this->fail('No exception was thrown.');
    } catch (SmsException $e) {
        expect($e->gateway)->toBe('bulksmsbd')
            ->and($e->getMessage())->toContain('BulkSMSBD')->not->toContain('secret/key')->not->toContain('secret\/key')
            ->and($e->getPrevious())->toBeNull();
    }
});

test('a success code sent as a string is accepted', function () {
    Http::fake([
        'bulksmsbd.net/*' => Http::response(['response_code' => '202']),
        'api.sms.net.bd/*' => Http::response(['error' => '0']),
    ]);

    Sms::send('bulksmsbd', ['api_key' => 'secret-key', 'sender_id' => '8809600000000'], '01712345678', 'Hello');
    Sms::send('alpha_sms', ['api_key' => 'secret-key'], '01712345678', 'Hello');

    Http::assertSentCount(2);
});

test('an answer without a success code is a refusal', function () {
    Http::fake(['*' => Http::response('<html>Maintenance</html>')]);

    Sms::send('alpha_sms', ['api_key' => 'secret-key'], '01712345678', 'Hello');
})->throws(SmsException::class);

test('a phone without digits is refused before anything is sent', function () {
    Http::fake();

    expect(fn () => Sms::send('alpha_sms', ['api_key' => 'secret-key'], 'N/A', 'Hello'))
        ->toThrow(SmsException::class, 'not a phone number');

    Http::assertNothingSent();
});
