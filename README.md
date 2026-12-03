# Laravel SMS Gateway

Send SMS from Laravel through Bangladeshi gateways. The package only sends: you keep the credentials wherever you like (database, `.env`, ...) and pass them in, so each client can use a different gateway without code changes.

| Gateway      | Key            | Credentials             |
| ------------ | -------------- | ----------------------- |
| BulkSMSBD    | `bulksmsbd`    | `api_key`, `sender_id`  |
| SSL Wireless | `ssl_wireless` | `api_token`, `sender_id` |
| Alpha SMS    | `alpha_sms`    | `api_key`               |

## Requirements

PHP 8.2+ and Laravel 11, 12 or 13.

## Installation

```bash
composer require sudippalash/sms-gateway
```

The service provider and the `Sms` facade are registered automatically. To change the country code, timeout or a gateway's URL, publish the config:

```bash
php artisan vendor:publish --tag=sms-gateway-config
```

## Usage

```php
use Sudip\SmsGateway\Exceptions\SmsException;
use Sudip\SmsGateway\Facades\Sms;

try {
    Sms::send('bulksmsbd', ['api_key' => '...', 'sender_id' => '...'], '01712345678', 'Your code is 123456');
} catch (SmsException $e) {
    // $e->gateway is the gateway key. The message never holds the credentials, so it's safe to log.
    report($e);
}
```

`send()` throws an `SmsException` when a credential is missing, the phone number has no digits or the gateway refuses the SMS, and an `InvalidArgumentException` for an unknown gateway key.

### Phone numbers

Numbers are sent as digits with the country code. `+880 1712-345678`, `008801712345678` and `01712345678` all become `8801712345678`. A number starting with a single `0` gets `country_code` from the config (default `880`) in place of the `0`.

### Building a settings form

`Sms::gateways()` returns every gateway with its name and fields, so an app can build its settings form from it:

```php
foreach (Sms::gateways() as $key => $gateway) {
    $gateway['name'];   // "BulkSMSBD"
    $gateway['fields']; // ['api_key' => 'secret', 'sender_id' => 'text']
}
```

A `secret` field should be stored encrypted (e.g. an `encrypted:array` cast) and never sent back to the browser.

## Adding a gateway

1. Write a class that implements `Sudip\SmsGateway\Contracts\SmsInterface`. It receives the credentials, the normalised number and the message, and throws when the gateway refuses the SMS.
2. Add an entry to the `gateways` array in the config with its `name`, `driver` (your class), `url` and `fields`.

In your own app, do both in the published config. To add it to the package, send a pull request with a test.

## Testing

```bash
composer test
```

In your app, fake the HTTP calls with `Http::fake()`.

## License

MIT. See [LICENSE](LICENSE).
