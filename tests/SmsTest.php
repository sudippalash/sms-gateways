<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Sudip\SmsGateway\Contracts\SmsInterface;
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
    $answer = ['response_code' => 202, 'success_message' => 'SMS Submitted Successfully'];
    Http::fake(['bulksmsbd.net/*' => Http::response($answer)]);

    $result = Sms::send('bulksmsbd', ['api_key' => 'secret-key', 'sender_id' => '8809600000000'], '01712345678', 'Your code is 123456');

    expect($result)->toBe(['success' => true, 'message' => 'SMS Submitted Successfully', 'response' => $answer]);

    Http::assertSent(fn (Request $request) => $request['api_key'] === 'secret-key'
        && $request['senderid'] === '8809600000000'
        && $request['number'] === '8801712345678'
        && $request['message'] === 'Your code is 123456');
});

test('an SMS is sent through SSL Wireless', function () {
    $answer = ['status' => 'SUCCESS', 'error_message' => ''];
    Http::fake(['smsplus.sslwireless.com/*' => Http::response($answer)]);

    $result = Sms::send('ssl_wireless', ['api_token' => 'secret-token', 'sender_id' => 'BRAND'], '01712345678', 'Hello');

    // The gateway has no message for a success, so the package gives one.
    expect($result)->toBe(['success' => true, 'message' => 'SMS sent through SSL Wireless.', 'response' => $answer]);

    Http::assertSent(fn (Request $request) => $request['api_token'] === 'secret-token'
        && $request['sid'] === 'BRAND'
        && $request['msisdn'] === '8801712345678');
});

test('an SMS is sent through Alpha SMS', function () {
    $answer = ['error' => 0, 'msg' => 'Request successfully submitted'];
    Http::fake(['api.sms.net.bd/*' => Http::response($answer)]);

    $result = Sms::send('alpha_sms', ['api_key' => 'secret-key'], '01712345678', 'Hello');

    expect($result)->toBe(['success' => true, 'message' => 'Request successfully submitted', 'response' => $answer]);

    Http::assertSent(fn (Request $request) => $request['api_key'] === 'secret-key' && $request['to'] === '8801712345678');
});

test('a missing credential is refused before anything is sent', function () {
    Http::fake();

    $result = Sms::send('bulksmsbd', ['api_key' => 'secret-key'], '01712345678', 'Hello');

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('sender_id')
        ->and($result['response'])->toBeNull();

    Http::assertNothingSent();
});

test('a phone without digits is refused before anything is sent', function () {
    Http::fake();

    $result = Sms::send('alpha_sms', ['api_key' => 'secret-key'], 'N/A', 'Hello');

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('not a phone number');

    Http::assertNothingSent();
});

test('a refused SMS is answered without the credentials', function () {
    Http::fake(['*' => Http::response(['response_code' => 1002, 'error_message' => 'key secret/key is wrong'])]);

    $result = Sms::send('bulksmsbd', ['api_key' => 'secret/key', 'sender_id' => '8809600000000'], '01712345678', 'Hello');

    expect($result)->toBe([
        'success' => false,
        'message' => 'key *** is wrong',
        'response' => ['response_code' => 1002, 'error_message' => 'key *** is wrong'],
    ]);
});

test('an HTTP error is answered with the gateway response and without the credentials', function () {
    // The "/" is JSON-escaped in the body, so the token comes back as "secret\/token".
    Http::fake(['*' => Http::response(['status' => 'FAILED', 'error_message' => 'token secret/token is wrong'], 401)]);

    $result = Sms::send('ssl_wireless', ['api_token' => 'secret/token', 'sender_id' => 'BRAND'], '01712345678', 'Hello');

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain('401')->not->toContain('secret/token')->not->toContain('secret\/token')
        ->and($result['response'])->toBe(['status' => 'FAILED', 'error_message' => 'token *** is wrong']);
});

test('a success code sent as a string is accepted', function () {
    Http::fake([
        'bulksmsbd.net/*' => Http::response(['response_code' => '202']),
        'api.sms.net.bd/*' => Http::response(['error' => '0']),
    ]);

    expect(Sms::send('bulksmsbd', ['api_key' => 'secret-key', 'sender_id' => '8809600000000'], '01712345678', 'Hello')['success'])->toBeTrue()
        ->and(Sms::send('alpha_sms', ['api_key' => 'secret-key'], '01712345678', 'Hello')['success'])->toBeTrue();
});

test('an answer without a success code is not a success', function () {
    Http::fake(['*' => Http::response('<html>Maintenance</html>')]);

    $result = Sms::send('alpha_sms', ['api_key' => 'secret-key'], '01712345678', 'Hello');

    expect($result)->toBe(['success' => false, 'message' => 'Alpha SMS did not accept the SMS.', 'response' => null]);
});
