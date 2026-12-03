<?php

namespace Sudip\SmsGateway;

use InvalidArgumentException;
use Sudip\SmsGateway\Contracts\SmsInterface;
use Sudip\SmsGateway\Exceptions\SmsException;
use Throwable;

class SmsManager
{
    /**
     * Every gateway in config/sms-gateway.php, keyed by gateway, e.g. to build a settings form.
     *
     * @return array<string, array{name: string, driver: class-string<SmsInterface>, url: string, fields: array<string, 'text'|'secret'>}>
     */
    public function gateways(): array
    {
        return config('sms-gateway.gateways');
    }

    /**
     * The driver of a gateway, e.g. driver('bulksmsbd').
     */
    public function driver(string $gateway): SmsInterface
    {
        $driver = config("sms-gateway.gateways.{$gateway}.driver");

        if (! $driver) {
            throw new InvalidArgumentException("Unsupported SMS gateway: {$gateway}");
        }

        return app($driver);
    }

    /**
     * Send an SMS through a gateway with the given credentials, e.g.
     * send('bulksmsbd', ['api_key' => '...', 'sender_id' => '...'], '01712345678', 'Hello').
     *
     * @param  array<string, string>  $credentials
     *
     * @throws SmsException when a credential is missing or the gateway doesn't accept the SMS.
     */
    public function send(string $gateway, array $credentials, string $phone, string $message): void
    {
        $driver = $this->driver($gateway);
        $gatewayName = config("sms-gateway.gateways.{$gateway}.name");

        foreach (array_keys(config("sms-gateway.gateways.{$gateway}.fields")) as $field) {
            if (blank($credentials[$field] ?? null)) {
                throw new SmsException($gateway, "{$gatewayName} needs the {$field} credential.");
            }
        }

        try {
            $driver->send($credentials, $this->normalisePhone($phone), $message);
        } catch (Throwable $e) {
            // The error can hold the request, and so the credentials. The original
            // exception isn't kept as "previous", because loggers print it too.
            $error = str_replace(array_values($credentials), '***', $e->getMessage());

            throw new SmsException($gateway, "SMS to {$phone} through {$gatewayName} not sent: {$error}");
        }
    }

    /**
     * The number as the gateways want it: digits only, with the country code,
     * e.g. "+880 1712-345678", "008801712345678" and "01712345678" all become "8801712345678".
     */
    public function normalisePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        if (str_starts_with($digits, '00')) {
            return substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            return config('sms-gateway.country_code').substr($digits, 1);
        }

        return $digits;
    }
}
