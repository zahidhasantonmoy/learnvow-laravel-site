<?php

namespace App\Exceptions;

use RuntimeException;

class DeviceLimitExceededException extends RuntimeException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? __('auth.device_limit_exceeded'));
    }
}
