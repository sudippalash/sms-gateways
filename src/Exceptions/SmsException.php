<?php

namespace Sudip\SmsGateway\Exceptions;

use RuntimeException;

/**
 * An SMS that wasn't sent. The message never holds the credentials, so it is
 * safe to log.
 */
class SmsException extends RuntimeException
{
    public function __construct(public readonly string $gateway, string $message)
    {
        parent::__construct($message);
    }
}
