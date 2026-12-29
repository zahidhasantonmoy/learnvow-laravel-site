<?php

namespace App\Services;

use Illuminate\Support\Str;

/**
 * Parses LearnVow "*Book Details.md" documents into structured Book attributes + license_json.
 */
class BookDetailsMarkdownParser
{
    /**
     * @return array{
     *   title: ?string,
     *   subtitle: ?string,
     *   author_name: ?string,
     *   publisher: ?string,
     *   published_year: ?int,
     *   edition: ?string,
     *   isbn: ?string,
     *   language: string,
     *   page_count: ?int,
     *   format: ?string,
     *   description: ?string,
     *   sample_excerpt: ?string,
     *   is_public_domain: bool,
     *   license_json: array<string, mixed>,
     * }
     */
    public function parse(string $markdown): array
    {
        $fields = $this->extractKeyValues($markdown);
        $verificationNotes = $this->extractSectionBody($markdown, 'যাচাই নোট');
        $verifiedAt = $this->extractVerificationDate($markdown);

        $title = $this->cleanValue($fields['বইয়ের সম্পূর্ণ নাম'] ?? null);
        $subtitle = $this->cleanValue($fields['সাবটাইটেল'] ?? null);
        $authorName = $this->cleanValue($fields['লেখক'] ?? null);
        $publisher = $this->cleanValue($fields['প্রকাশক'] ?? null);
        $edition = $this->cleanValue($fields['সংস্করণ'] ?? null);
        $isbn = $this->cleanValue($fields['ISBN'] ?? null);
        $format = $this->cleanValue($fields['ফাইল ফরম্যাট'] ?? null);

        $yearRaw = $this->cleanValue($fields['প্রকাশনার সাল'] ?? null);
        $publishedYear = ($yearRaw !== null && preg_match('/\b(1\d{3}|20\d{2})\b/', $yearRaw, $m))
            ? (int) $m[1]
            : null;

        $pagesRaw = $this->cleanValue($fields['মোট পৃষ্ঠা'] ?? null);
        $pageCount = ($pagesRaw !== null && preg_match('/(\d+)/', $pagesRaw, $m))
            ? (int) $m[1]
            : null;

        $langRaw = mb_strtolower((string) ($this->cleanValue($fields['ভাষা'] ?? null) ?? 'en'));
        $language = (str_contains($langRaw, 'bangla') || str_contains($langRaw, 'bengali') || str_contains($langRaw, 'বাংলা'))
            ? 'bn'
            : 'en';

        $intro = $this->cleanValue($fields['পরিচিতি'] ?? null);
        $summary = $this->cleanValue($fields['সারসংক্ষেপ'] ?? null);
        $bdRelevance = $this->cleanValue($fields['বাংলাদেশের পাঠকদের জন্য উপযোগিতা'] ?? null);

        $descParts = array_values(array_filter([$intro, $summary, $bdRelevance]));
        $description = $descParts !== [] ? implode("\n\n", $descParts) : null;

        $licenseType = $this->cleanValue($fields['লাইসেন্স'] ?? $fields['লাইসেন্সের ধরন'] ?? null) ?? 'All Rights Reserved';
        $decision = $this->cleanValue($fields['সিদ্ধান্ত'] ?? null);
        $copyrightStatus = $this->cleanValue($fields['কপিরাইট স্ট্যাটাস'] ?? null);
        $bdStatus = $this->cleanValue($fields['বাংলাদেশে অবস্থা'] ?? null);
        $intlStatus = $this->cleanValue($fields['আন্তর্জাতিক অবস্থা'] ?? null);
        $sourceName = $this->cleanValue($fields['বইটি যেখান থেকে পাওয়া হয়েছে'] ?? null);
        $sourceUrl = $this->cleanValue($fields['মূল ওয়েবসাইটের লিংক'] ?? $fields['উৎস'] ?? null);
        $attribution = $this->cleanValue($fields['Attribution শর্ত'] ?? $fields['কৃতিত্ব (Attribution)'] ?? null);

        $isPublicDomain = str_contains(mb_strtolower($licenseType), 'public domain')
            || str_contains(mb_strtolower((string) $copyrightStatus), 'public domain')
            || str_contains(mb_strtolower((string) $bdStatus), 'public domain');

        $tier = null;
        if ($decision !== null && preg_match('/(Tier\s*\d+)/i', $decision, $tm)) {
            $tier = $tm[1];
        } elseif ($isPublicDomain) {
            $tier = 'Tier 1';
        }

        $licenseJson = array_filter([
            'license_type' => $licenseType,
            'decision' => $decision,
            'tier' => $tier,
            'copyright_status' => $copyrightStatus,
            'bd_status' => $bdStatus,
            'intl_status' => $intlStatus,
            'commercial_use' => $this->cleanValue($fields['বাণিজ্যিক ব্যবহার'] ?? null),
            'derivative' => $this->cleanValue($fields['পরিবর্তন (ডেরিভেটিভ)'] ?? null),
            'share_alike' => $this->cleanValue($fields['ShareAlike'] ?? null),
            'attribution' => $attribution,
            'source_name' => $sourceName,
            'source_url' => $sourceUrl,
            'edition' => $edition,
            'publisher' => $publisher,
            'published_year' => $publishedYear,
            'format' => $format,
            'verification_notes' => $verificationNotes,
            'verified_at' => $verifiedAt,
            'notes' => $this->cleanValue($fields['মন্তব্য'] ?? null),
            'takedown_contact' => 'copyright@vynixcore.top',
        ], fn (mixed $v): bool => $v !== null && $v !== '');

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'author_name' => $authorName,
            'publisher' => $publisher,
            'published_year' => $publishedYear,
            'edition' => $edition,
            'isbn' => $isbn,
            'language' => $language,
            'page_count' => $pageCount,
            'format' => $format,
            'description' => $description,
            'sample_excerpt' => $intro ?: ($summary ? Str::limit($summary, 600) : null),
            'is_public_domain' => $isPublicDomain,
            'license_json' => $licenseJson,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function extractKeyValues(string $markdown): array
    {
        $map = [];
        $lines = preg_split("/\r\n|\n|\r/", $markdown) ?: [];

        foreach ($lines as $line) {
            if (preg_match('/^\s*-\s*\*\*(.+?)\*\*\s*(.+)$/u', $line, $matches)) {
                $key = (string) preg_replace('/[:：\s]+$/u', '', trim($matches[1]));
                $val = trim($matches[2]);
                if ($key !== '' && $val !== '') {
                    $map[$key] = $val;
                }
            }
        }

        return $map;
    }

    private function extractSectionBody(string $markdown, string $headingPrefix): ?string
    {
        if (preg_match('/^##\s+'.preg_quote($headingPrefix, '/').'[^\n]*\R(.*?)(?=\R---|\R##\s+|\z)/msu', $markdown, $m)) {
            $body = trim($m[1]);

            return $body !== '' ? $body : null;
        }

        return null;
    }

    private function extractVerificationDate(string $markdown): ?string
    {
        if (preg_match('/^##\s+যাচাই নোট\s*\(([^)]+)\)/mu', $markdown, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private function cleanValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || in_array(mb_strtolower($trimmed), ['not available', 'not verified', 'n/a', 'none', '-'], true)) {
            return null;
        }

        return $trimmed;
    }
}
