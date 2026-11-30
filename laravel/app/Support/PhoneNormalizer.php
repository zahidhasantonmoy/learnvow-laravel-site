<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class PhoneNormalizer
{
    /**
     * Normalize Bangladeshi local or international phone numbers to E.164 format.
     * Examples: 01712345678 / 8801712345678 / +880 1712-345678 -> +8801712345678
     */
    public static function normalize(string $input): string
    {
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', trim($input)) ?? '';

        if ($cleaned === '') {
            throw ValidationException::withMessages([
                'phone' => [__('auth.invalid_phone')],
            ]);
        }

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+'.substr($cleaned, 2);
        }

        // Bangladesh 11-digit mobile starting with 01[3-9]
        if (preg_match('/^01[3-9]\d{8}$/', $cleaned)) {
            return '+88'.$cleaned;
        }

        // Bangladesh with 880 prefix without leading +
        if (preg_match('/^8801[3-9]\d{8}$/', $cleaned)) {
            return '+'.$cleaned;
        }

        // Valid E.164 international format
        if (preg_match('/^\+[1-9]\d{7,14}$/', $cleaned)) {
            return $cleaned;
        }

        throw ValidationException::withMessages([
            'phone' => [__('auth.invalid_phone')],
        ]);
    }
}
