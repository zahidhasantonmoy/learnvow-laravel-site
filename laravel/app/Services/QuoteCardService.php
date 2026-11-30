<?php

namespace App\Services;

use App\Jobs\GenerateQuoteCardJob;
use App\Models\Highlight;
use App\Models\QuoteCard;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Generates shareable cover-branded quote card images from reader highlights via a queued job.
 */
class QuoteCardService
{
    public function requestCard(User $user, Highlight $highlight): QuoteCard
    {
        if ($highlight->user_id !== $user->id) {
            throw new AuthorizationException('You can only generate quote cards from your own highlights.');
        }

        $existing = QuoteCard::query()->where('highlight_id', $highlight->id)->first();
        if ($existing !== null && $existing->status === 'ready' && $existing->image_path !== null) {
            return $existing;
        }

        $card = $existing ?? QuoteCard::query()->create([
            'user_id' => $user->id,
            'highlight_id' => $highlight->id,
            'book_id' => $highlight->book_id,
            'disk' => 'public',
            'status' => 'queued',
            'share_token' => strtolower(Str::random(16)),
        ]);

        GenerateQuoteCardJob::dispatch($card->id);

        return $card->fresh(['highlight', 'book.author']);
    }

    public function renderCardImage(QuoteCard $card): QuoteCard
    {
        $card->loadMissing(['highlight', 'book.author']);

        $quote = trim((string) ($card->highlight?->selected_text ?? ''));
        $bookTitle = (string) ($card->book?->title ?? 'LearnVow');
        $authorName = (string) ($card->book?->author?->pen_name ?? 'LearnVow Author');
        $accentHex = match ($card->highlight?->color) {
            'green' => '#1B5E3B',
            'blue' => '#14304A',
            'pink' => '#BE185D',
            default => '#D97706',
        };

        $lines = $this->wrapText($quote, 46, 5);
        $lineElements = '';
        $y = 220;
        foreach ($lines as $line) {
            $escaped = $this->xmlEscape($line);
            $lineElements .= "<text x=\"120\" y=\"{$y}\" font-family=\"'Noto Serif Bengali', Georgia, serif\" font-size=\"36\" fill=\"#14304A\">{$escaped}</text>\n";
            $y += 54;
        }

        $safeBook = $this->xmlEscape(Str::limit($bookTitle, 64));
        $safeAuthor = $this->xmlEscape(Str::limit($authorName, 54));

        $svg = <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630" viewBox="0 0 1200 630">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#FDF8EE"/>
      <stop offset="100%" stop-color="#F5ECDA"/>
    </linearGradient>
    <linearGradient id="spine" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="#0D3A26"/>
      <stop offset="100%" stop-color="#1B5E3B"/>
    </linearGradient>
  </defs>
  <rect width="1200" height="630" fill="url(#bg)"/>
  <rect x="0" y="0" width="52" height="630" fill="url(#spine)"/>
  <rect x="52" y="0" width="8" height="630" fill="{$accentHex}"/>
  <text x="115" y="150" font-family="Georgia, serif" font-size="110" font-weight="bold" fill="{$accentHex}" opacity="0.85">“</text>
  {$lineElements}
  <line x1="120" y1="500" x2="1080" y2="500" stroke="#D9CEB8" stroke-width="2"/>
  <text x="120" y="545" font-family="'Noto Serif Bengali', Georgia, serif" font-size="26" font-weight="bold" fill="#0D3A26">{$safeBook}</text>
  <text x="120" y="582" font-family="'Hind Siliguri', sans-serif" font-size="20" fill="#14304A" opacity="0.8">— {$safeAuthor}</text>
  <text x="1080" y="562" text-anchor="end" font-family="'Hind Siliguri', sans-serif" font-size="22" font-weight="bold" fill="#1B5E3B">LearnVow · শেখার অঙ্গীকার</text>
</svg>
SVG;

        $path = "quote-cards/{$card->share_token}.svg";
        Storage::disk($card->disk ?: 'public')->put($path, $svg);

        $card->forceFill([
            'image_path' => $path,
            'status' => 'ready',
            'generated_at' => now(),
        ])->save();

        return $card->fresh();
    }

    /**
     * @return list<string>
     */
    private function wrapText(string $text, int $maxChars, int $maxLines): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if (mb_strlen($candidate) > $maxChars && $current !== '') {
                $lines[] = $current;
                $current = $word;
                if (count($lines) >= $maxLines - 1) {
                    break;
                }
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = Str::limit($current, $maxChars + 4);
        }

        return $lines !== [] ? array_slice($lines, 0, $maxLines) : ['LearnVow Highlight'];
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
