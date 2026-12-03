<?php

namespace App\Exceptions;

use RuntimeException;

class OtpCooldownException extends RuntimeException
{
    public function __construct(
        public readonly int $retryAfter,
        ?string $message = null,
    ) {
        parent::__construct($message ?? "Please wait {$retryAfter} seconds before requesting another OTP.");
    }
}
