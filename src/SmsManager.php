<?php

namespace Sudip\SmsGateway;

use Illuminate\Support\Str;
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
     * @throws SmsException when a credential is missing, the phone has no digits or the gateway doesn't accept the SMS.
     */
    public function send(string $gateway, array $credentials, string $phone, string $message): void
    {
        $driver = $this->driver($gateway);
        $gatewayName = config("sms-gateway.gateways.{$gateway}.name");
        $fields = config("sms-gateway.gateways.{$gateway}.fields", []);

        foreach (array_keys($fields) as $field) {
            if (blank($credentials[$field] ?? null)) {
                throw new SmsException($gateway, "{$gatewayName} needs the {$field} credential.");
            }
        }

        $number = $this->normalisePhone($phone);

        if ($number === '') {
            throw new SmsException($gateway, "SMS through {$gatewayName} not sent: \"{$phone}\" is not a phone number.");
        }

        try {
            $driver->send($credentials, $number, $message);
        } catch (Throwable $e) {
            // The error can hold the request or a whole response page. The original
            // exception isn't kept as "previous", because loggers print it too.
            $error = Str::limit($this->hideSecrets($e->getMessage(), $credentials, $fields), 300);

            throw new SmsException($gateway, "SMS to {$phone} through {$gatewayName} not sent: {$error}");
        }
    }

    /**
     * The text with every "secret" credential replaced by ***.
     */
    private function hideSecrets(string $text, array $credentials, array $fields): string
    {
        foreach ($fields as $field => $type) {
            $secret = $credentials[$field] ?? null;

            if ($type !== 'secret' || ! is_scalar($secret)) {
                continue;
            }

            $secret = (string) $secret;

            // A gateway can echo the secret as it is, JSON-escaped or URL-encoded.
            $text = str_replace(
                [$secret, trim(json_encode($secret), '"'), urlencode($secret), rawurlencode($secret)],
                '***',
                $text
            );
        }

        return $text;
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
