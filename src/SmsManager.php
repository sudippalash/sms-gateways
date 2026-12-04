<?php

namespace Sudip\SmsGateway;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Sudip\SmsGateway\Contracts\SmsInterface;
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
     * The answer has the same shape for every gateway and never holds a
     * "secret" credential, so it is safe to log:
     * - success: whether the gateway accepted the SMS.
     * - message: the gateway's message, or why the SMS wasn't sent.
     * - response: the gateway's own answer, or null when it gave none.
     *
     * @param  array<string, string>  $credentials
     * @return array{success: bool, message: string, response: ?array}
     *
     * @throws InvalidArgumentException for a gateway that isn't in the config.
     */
    public function send(string $gateway, array $credentials, string $phone, string $message): array
    {
        $driver = $this->driver($gateway);
        $gatewayName = config("sms-gateway.gateways.{$gateway}.name");
        $fields = config("sms-gateway.gateways.{$gateway}.fields", []);

        foreach (array_keys($fields) as $field) {
            if (blank($credentials[$field] ?? null)) {
                return $this->notSent("{$gatewayName} needs the {$field} credential.");
            }
        }

        $number = $this->normalisePhone($phone);

        if ($number === '') {
            return $this->notSent("\"{$phone}\" is not a phone number.");
        }

        try {
            $result = $driver->send($credentials, $number, $message);
        } catch (Throwable $e) {
            // A gateway that answers with an HTTP error still has an answer to show.
            $result = $this->notSent($e->getMessage(), $e instanceof RequestException ? $e->response->json() : null);
        }

        $hideSecrets = fn (string $text) => $this->hideSecrets($text, $credentials, $fields);

        // An error can hold the request or a whole response page, so it is cut short.
        $result['message'] = Str::limit($hideSecrets($result['message']), 300);

        if ($result['message'] === '') {
            $result['message'] = $result['success'] ? "SMS sent through {$gatewayName}." : "{$gatewayName} did not accept the SMS.";
        }

        if (is_array($result['response'])) {
            array_walk_recursive($result['response'], function (&$value) use ($hideSecrets) {
                $value = is_string($value) ? $hideSecrets($value) : $value;
            });
        }

        return $result;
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

    /**
     * @return array{success: false, message: string, response: ?array}
     */
    private function notSent(string $message, ?array $response = null): array
    {
        return ['success' => false, 'message' => $message, 'response' => $response];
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
}
