<?php

namespace App\Support;

class BanglaTransliterator
{
    /**
     * Map Bengali Unicode characters to phonetic Latin/Banglish equivalents for search indexing.
     *
     * @var array<string, string>
     */
    private const MAP = [
        // Independent vowels
        'অ' => 'o', 'আ' => 'a', 'ই' => 'i', 'ঈ' => 'i', 'উ' => 'u', 'ঊ' => 'u',
        'ঋ' => 'ri', 'এ' => 'e', 'ঐ' => 'oi', 'ও' => 'o', 'ঔ' => 'ou',
        // Consonants
        'ক' => 'k', 'খ' => 'kh', 'গ' => 'g', 'ঘ' => 'gh', 'ঙ' => 'ng',
        'চ' => 'ch', 'ছ' => 'chh', 'জ' => 'j', 'ঝ' => 'jh', 'ঞ' => 'n',
        'ট' => 't', 'ঠ' => 'th', 'ড' => 'd', 'ঢ' => 'dh', 'ণ' => 'n',
        'ত' => 't', 'থ' => 'th', 'দ' => 'd', 'ধ' => 'dh', 'ন' => 'n',
        'প' => 'p', 'ফ' => 'f', 'ব' => 'b', 'ভ' => 'bh', 'ম' => 'm',
        'য' => 'j', 'র' => 'r', 'ল' => 'l', 'শ' => 'sh', 'ষ' => 'sh',
        'স' => 's', 'হ' => 'h', 'ড়' => 'r', 'ঢ়' => 'rh', 'য়' => 'y',
        'ৎ' => 't', 'ং' => 'ng', 'ঃ' => 'h', 'ঁ' => 'n',
        // Dependent vowel signs (kars)
        'া' => 'a', 'ি' => 'i', 'ী' => 'i', 'ু' => 'u', 'ূ' => 'u',
        'ৃ' => 'ri', 'ে' => 'e', 'ৈ' => 'oi', 'ো' => 'o', 'ৌ' => 'ou',
        '্' => '',
        // Bengali numerals
        '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
        '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
    ];

    /**
     * Transliterate a Bengali string into searchable Latin phonetic forms.
     */
    public static function toLatin(string $text): string
    {
        if (trim($text) === '') {
            return '';
        }

        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($chars)) {
            return '';
        }

        $kars = ['া', 'ি', 'ী', 'ু', 'ূ', 'ৃ', 'ে', 'ৈ', 'ো', 'ৌ', '্'];
        $consonants = [
            'ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ', 'ছ', 'জ', 'ঝ', 'ঞ',
            'ট', 'ঠ', 'ড', 'ঢ', 'ণ', 'ত', 'থ', 'দ', 'ধ', 'ন',
            'প', 'ফ', 'ব', 'ভ', 'ম', 'য', 'র', 'ল', 'শ', 'ষ',
            'স', 'হ', 'ড়', 'ঢ়', 'য়',
        ];

        $out = '';
        $count = count($chars);

        for ($i = 0; $i < $count; $i++) {
            $ch = $chars[$i];
            $next = $chars[$i + 1] ?? null;

            if (isset(self::MAP[$ch])) {
                $out .= self::MAP[$ch];
                // Inherent vowel between adjacent consonants without hasanta or vowel kar
                if (
                    in_array($ch, $consonants, true)
                    && $next !== null
                    && ! in_array($next, $kars, true)
                    && in_array($next, $consonants, true)
                ) {
                    $out .= 'a';
                }
            } elseif (preg_match('/[a-zA-Z0-9\s\-]/', $ch)) {
                $out .= mb_strtolower($ch);
            } else {
                $out .= ' ';
            }
        }

        return trim((string) preg_replace('/\s+/', ' ', mb_strtolower($out)));
    }

    /**
     * Build a deduplicated alias string combining original, English, slug, and phonetic variants.
     *
     * @param  array<int, ?string>  $parts
     */
    public static function buildAliasString(array $parts): string
    {
        $tokens = [];

        foreach ($parts as $part) {
            if (! is_string($part) || trim($part) === '') {
                continue;
            }

            $clean = trim($part);
            $tokens[] = $clean;
            $tokens[] = str_replace('-', ' ', $clean);

            $latin = self::toLatin($clean);
            if ($latin !== '') {
                $tokens[] = $latin;
                // Add common Bangla spelling variant (a <-> o, bh <-> v, sh <-> s)
                $variant = str_replace(['bh', 'chh'], ['v', 'ch'], $latin);
                if ($variant !== $latin) {
                    $tokens[] = $variant;
                }
            }
        }

        $unique = array_values(array_unique(array_filter(array_map('trim', $tokens))));

        return implode(' | ', $unique);
    }
}
