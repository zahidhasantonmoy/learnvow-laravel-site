<?php

namespace App\Exceptions;

use RuntimeException;

class AccountBlockedException extends RuntimeException
{
    public function __construct(
        public readonly string $accountStatus,
        ?string $message = null,
    ) {
        parent::__construct($message ?? __('auth.account_blocked', ['status' => $accountStatus]));
    }
}
