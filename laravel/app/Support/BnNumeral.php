<?php

namespace App\Support;

class BnNumeral
{
    private const EN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    private const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public static function shouldUseBengali(?bool $override = null): bool
    {
        if ($override !== null) {
            return $override;
        }

        $request = request();
        $cookie = $request?->cookie('learnvow_bn_digits');

        if ($cookie === '1') {
            return true;
        }

        if ($cookie === '0') {
            return false;
        }

        return app()->getLocale() === 'bn';
    }

    public static function convert(string|int|float $value, ?bool $bengali = null): string
    {
        $str = (string) $value;

        return self::shouldUseBengali($bengali)
            ? str_replace(self::EN_DIGITS, self::BN_DIGITS, $str)
            : $str;
    }

    /**
     * Format an integer poisha amount as BDT currency (e.g. 15000 -> ৳150 or ৳১৫০).
     */
    public static function formatPrice(int $poisha, ?bool $bengali = null): string
    {
        if ($poisha <= 0) {
            return app()->getLocale() === 'bn' ? 'ফ্রি' : 'Free';
        }

        $taka = intdiv($poisha, 100);
        $rem = $poisha % 100;

        $formatted = $rem === 0
            ? number_format($taka)
            : number_format($taka).'.'.str_pad((string) $rem, 2, '0', STR_PAD_LEFT);

        return '৳'.self::convert($formatted, $bengali);
    }
}
