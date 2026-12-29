<?php

namespace App\Services;

use App\Jobs\GenerateWatermarkedEpubJob;
use App\Models\AuditLog;
use App\Models\Book;
use App\Models\OfflineDownload;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Generates cached Social-DRM watermarked EPUBs for paid offline downloads
 * and clean DRM-free EPUBs for free / public-domain titles.
 *
 * Raw source EPUBs and private storage paths are NEVER exposed to clients.
 */
class WatermarkService
{
    public const SIGNED_DOWNLOAD_TTL_MINUTES = 15;

    public function __construct(
        private readonly EntitlementService $entitlements,
        private readonly ReaderService $reader,
    ) {}

    /**
     * Request (or retrieve cached) offline watermarked EPUB grant for an entitled user+book.
     *
     * @return array{grant: OfflineDownload, cached: bool, signed_url: ?string, expires_at: ?string}
     */
    public function requestOfflineDownload(
        User $user,
        Book $book,
        ?string $deviceId = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): array {
        $access = $this->entitlements->resolve($user, $book);

        if (! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
            throw new AuthorizationException(__('drm.errors.entitlement_required'));
        }

        if ($book->is_free || $book->is_public_domain) {
            throw new AuthorizationException(__('drm.drm_free_notice'));
        }

        $ownership = $this->entitlements->findOwnershipRecord($user, $book);
        $subscription = $access === EntitlementService::ACCESS_PREMIUM
            ? $this->entitlements->findActiveSubscription($user)
            : null;

        $orderId = $ownership?->order_id;
        $fingerprint = $this->buildFingerprint($user->id, $book->id, $orderId, $access);

        // Cache hit: reuse ready, non-revoked watermarked EPUB per user+book
        $cachedGrant = OfflineDownload::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->where('watermark_fingerprint', $fingerprint)
            ->where('status', 'ready')
            ->whereNull('revoked_at')
            ->latest('id')
            ->first();

        if (
            $cachedGrant !== null
            && $cachedGrant->storage_path
            && Storage::disk($cachedGrant->storage_disk ?: 'r2')->exists($cachedGrant->storage_path)
        ) {
            if ($deviceId !== null && trim($deviceId) !== '') {
                $cachedGrant->update(['device_id' => trim($deviceId)]);
            }

            [$url, $urlExpiresAt] = $this->signedDownloadUrl($cachedGrant, $deviceId);

            return [
                'grant' => $cachedGrant,
                'cached' => true,
                'signed_url' => $url,
                'expires_at' => $urlExpiresAt,
            ];
        }

        $grant = OfflineDownload::query()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
            'order_id' => $orderId,
            'device_id' => $deviceId ? trim($deviceId) : null,
            'access_source' => $access,
            'is_watermarked' => true,
            'status' => 'queued',
            'storage_disk' => 'r2',
            'watermark_token' => $this->generateUniqueToken(),
            'watermark_fingerprint' => $fingerprint,
            'max_downloads' => 10,
            'expires_at' => $subscription?->ends_at,
        ]);

        GenerateWatermarkedEpubJob::dispatch($grant->id, $ip, $userAgent);

        $grant = $grant->fresh();
        $signedUrl = null;
        $urlExpiresAt = null;

        if ($grant->status === 'ready') {
            [$signedUrl, $urlExpiresAt] = $this->signedDownloadUrl($grant, $deviceId);
        }

        return [
            'grant' => $grant,
            'cached' => false,
            'signed_url' => $signedUrl,
            'expires_at' => $urlExpiresAt,
        ];
    }

    /**
     * Build and persist the Social-DRM watermarked EPUB on the private R2 disk.
     * Embeds buyer name, email, and order ID in:
     *   1. OEBPS/content.opf metadata
     *   2. Visible OEBPS/ex-libris.xhtml first spine page
     *   3. Per-chapter footer inside every chapter XHTML
     */
    public function generateForGrant(
        OfflineDownload $grant,
        ?string $ip = null,
        ?string $userAgent = null,
    ): OfflineDownload {
        $grant->loadMissing(['user', 'book.author', 'book.chapters', 'order']);

        $user = $grant->user;
        $book = $grant->book;

        if ($user === null || $book === null) {
            $grant->update(['status' => 'failed']);

            throw new RuntimeException('Cannot watermark offline grant without user and book.');
        }

        $buyerName = (string) $user->name;
        $buyerEmail = (string) ($user->email ?: ($user->phone ?: "reader-{$user->id}@learnvow.local"));
        $orderRef = (string) (
            $grant->order?->order_number
            ?? ($grant->access_source === EntitlementService::ACCESS_PREMIUM
                ? "PREMIUM-USER-{$user->id}"
                : "OWNED-{$book->id}-{$user->id}")
        );
        $token = (string) ($grant->watermark_token ?: $this->generateUniqueToken());

        $watermarkEnabled = (bool) (app(AdminOperationsService::class)->currentSettings()['drm_social_watermark_enabled'] ?? 1);

        $binary = $this->assembleEpubBinary(
            book: $book,
            watermark: $watermarkEnabled ? [
                'buyer_name' => $buyerName,
                'buyer_email' => $buyerEmail,
                'order_ref' => $orderRef,
                'token' => $token,
                'issued_at' => now()->toIso8601String(),
            ] : null,
        );

        $disk = $grant->storage_disk ?: 'r2';
        $storagePath = sprintf(
            'watermarked-epubs/user-%d/book-%d-%s.epub',
            $user->id,
            $book->id,
            strtolower($token)
        );

        Storage::disk($disk)->put($storagePath, $binary);

        $grant->forceFill([
            'status' => 'ready',
            'storage_disk' => $disk,
            'storage_path' => $storagePath,
            'watermark_token' => $token,
            'is_watermarked' => $watermarkEnabled,
            'file_size_bytes' => strlen($binary),
            'generated_at' => now(),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'drm.watermark_generated',
            'subject_type' => OfflineDownload::class,
            'subject_id' => $grant->id,
            'before' => ['status' => 'queued'],
            'after' => [
                'book_id' => $book->id,
                'order_ref' => $orderRef,
                'access_source' => $grant->access_source,
                'watermark_token' => $token,
                'file_size_bytes' => $grant->file_size_bytes,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $grant->fresh();
    }

    /**
     * Authorize, track (like pdf_downloads), audit-log, and return the cached watermarked EPUB bytes.
     */
    public function consumeWatermarkedDownload(
        OfflineDownload $grant,
        User $user,
        ?string $ip = null,
        ?string $userAgent = null,
    ): string {
        $grant->loadMissing('book');

        if ($grant->user_id !== $user->id) {
            throw new AuthorizationException(__('drm.errors.access_denied'));
        }

        if ($grant->isRevoked()) {
            throw new AuthorizationException(__('drm.errors.download_revoked'));
        }

        $access = $this->entitlements->resolve($user, $grant->book);
        if (! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
            throw new AuthorizationException(__('drm.errors.entitlement_required'));
        }

        if ($grant->expires_at !== null && $grant->expires_at->isPast() && $access !== EntitlementService::ACCESS_OWNED) {
            throw new AuthorizationException(__('drm.errors.entitlement_required'));
        }

        if (! $grant->hasRemainingDownloads()) {
            throw new AuthorizationException(__('drm.errors.download_limit_reached'));
        }

        if ($grant->status !== 'ready') {
            throw new AuthorizationException(__('drm.errors.download_not_ready'));
        }

        $disk = $grant->storage_disk ?: 'r2';
        if (! $grant->storage_path || ! Storage::disk($disk)->exists($grant->storage_path)) {
            $grant = $this->generateForGrant($grant, $ip, $userAgent);
        }

        $binary = (string) Storage::disk($disk)->get((string) $grant->storage_path);

        $grant->forceFill([
            'download_count' => $grant->download_count + 1,
            'last_downloaded_at' => now(),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'drm.offline_downloaded',
            'subject_type' => OfflineDownload::class,
            'subject_id' => $grant->id,
            'before' => ['download_count' => $grant->download_count - 1],
            'after' => [
                'book_id' => $grant->book_id,
                'watermark_token' => $grant->watermark_token,
                'download_count' => $grant->download_count,
                'device_id' => $grant->device_id,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $binary;
    }

    /**
     * Build a clean, DRM-free, unwatermarked EPUB for free / public-domain books.
     */
    public function buildFreeEpubBinary(
        Book $book,
        ?User $user = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): string {
        if (! $book->is_free && ! $book->is_public_domain) {
            throw new AuthorizationException(__('drm.errors.not_free_book'));
        }

        if ($user !== null && $this->entitlements->resolve($user, $book) === EntitlementService::ACCESS_NONE) {
            throw new AuthorizationException(__('drm.errors.access_denied'));
        }

        $book->loadMissing(['author', 'chapters']);
        $binary = $this->assembleEpubBinary($book, watermark: null);

        AuditLog::query()->create([
            'actor_id' => $user?->id,
            'action' => 'drm.free_downloaded',
            'subject_type' => Book::class,
            'subject_id' => $book->id,
            'before' => null,
            'after' => [
                'book_slug' => $book->slug,
                'is_public_domain' => $book->is_public_domain,
                'is_watermarked' => false,
                'file_size_bytes' => strlen($binary),
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $binary;
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function signedDownloadUrl(OfflineDownload $grant, ?string $deviceId = null): array
    {
        $expiresAt = now()->addMinutes(self::SIGNED_DOWNLOAD_TTL_MINUTES);
        $params = [
            'offlineDownload' => $grant->id,
            'uid' => $grant->user_id,
        ];
        if ($deviceId !== null && trim($deviceId) !== '') {
            $params['device_id'] = trim($deviceId);
        }

        $url = URL::temporarySignedRoute('api.v1.offline_downloads.file', $expiresAt, $params);

        return [$url, $expiresAt->toIso8601String()];
    }

    public function buildFingerprint(int $userId, int $bookId, ?int $orderId, string $accessSource): string
    {
        return hash('sha256', sprintf('learnvow-wm|u:%d|b:%d|o:%d|s:%s', $userId, $bookId, $orderId ?? 0, $accessSource));
    }

    private function generateUniqueToken(): string
    {
        do {
            $token = 'LVWM-'.strtoupper(Str::random(12));
        } while (OfflineDownload::query()->where('watermark_token', $token)->exists());

        return $token;
    }

    /**
     * Assemble a standards-compliant EPUB 3 archive using PHP ZipArchive.
     *
     * @param  ?array{buyer_name: string, buyer_email: string, order_ref: string, token: string, issued_at: string}  $watermark
     */
    private function assembleEpubBinary(Book $book, ?array $watermark): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'lv_epub_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to allocate temporary file for EPUB assembly.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Unable to create EPUB archive.');
        }

        try {
            // 1. Uncompressed mimetype first per EPUB specification
            $zip->addFromString('mimetype', 'application/epub+zip');
            $zip->setCompressionName('mimetype', ZipArchive::CM_STORE);

            // 2. Container descriptor
            $zip->addFromString('META-INF/container.xml', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container">
  <rootfiles>
    <rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/>
  </rootfiles>
</container>
XML);

            $chapters = $book->chapters()->orderBy('chapter_number')->get();
            if ($chapters->isEmpty()) {
                $chapters = collect([
                    (object) [
                        'chapter_number' => 1,
                        'title' => $book->title,
                        'content_html' => '<h1>'.e($book->title).'</h1><p>'.e((string) ($book->sample_excerpt ?: $book->description)).'</p>',
                    ],
                ]);
            }

            $manifestItems = [];
            $spineRefs = [];

            // 3. Visible Ex-Libris page (ONLY for Social-DRM watermarked paid editions)
            if ($watermark !== null) {
                $manifestItems[] = '<item id="ex-libris" href="ex-libris.xhtml" media-type="application/xhtml+xml"/>';
                $spineRefs[] = '<itemref idref="ex-libris"/>';

                $exLibrisHtml = $this->renderExLibrisXhtml($book, $watermark);
                $zip->addFromString('OEBPS/ex-libris.xhtml', $exLibrisHtml);
            }

            // 4. Chapters (with per-chapter footer for paid watermarked copies; untouched for free/public-domain)
            $lang = e($book->language ?: 'bn');
            foreach ($chapters as $chapter) {
                $num = (int) $chapter->chapter_number;
                $id = "ch-{$num}";
                $href = "chapter-{$num}.xhtml";
                $manifestItems[] = "<item id=\"{$id}\" href=\"{$href}\" media-type=\"application/xhtml+xml\"/>";
                $spineRefs[] = "<itemref idref=\"{$id}\"/>";

                $bodyHtml = $chapter instanceof \App\Models\BookChapter
                    ? $this->reader->loadChapterHtml($chapter)
                    : (string) $chapter->content_html;

                $footerHtml = '';
                if ($watermark !== null) {
                    $footerText = sprintf(
                        'Ex Libris: %s (%s) · Order %s · Token %s',
                        e($watermark['buyer_name']),
                        e($watermark['buyer_email']),
                        e($watermark['order_ref']),
                        e($watermark['token']),
                    );
                    $footerHtml = "\n    <footer class=\"learnvow-watermark-footer\" style=\"margin-top:2em;padding-top:0.75em;border-top:1px solid #d6ccb5;font-size:0.75em;color:#555;\">{$footerText}</footer>";
                }

                $chTitle = e((string) $chapter->title);
                $chapterXhtml = <<<HTML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="{$lang}">
<head>
    <meta charset="utf-8" />
    <title>{$chTitle}</title>
</head>
<body>
    <article data-chapter-number="{$num}">
        {$bodyHtml}
    </article>{$footerHtml}
</body>
</html>
HTML;

                $zip->addFromString("OEBPS/{$href}", $chapterXhtml);
            }

            // 5. Package document (OEBPS/content.opf) with Social-DRM metadata or DRM-Free rights
            $titleEsc = e($book->title);
            $authorEsc = e((string) ($book->author?->pen_name ?: 'LearnVow'));
            $bookUuid = 'urn:uuid:learnvow-book-'.$book->id;
            $modifiedIso = now()->utc()->format('Y-m-d\TH:i:s\Z');

            if ($watermark !== null) {
                $nameEsc = e($watermark['buyer_name']);
                $emailEsc = e($watermark['buyer_email']);
                $orderEsc = e($watermark['order_ref']);
                $tokenEsc = e($watermark['token']);
                $extraMeta = <<<XML
    <dc:description>Licensed personal copy for {$nameEsc} ({$emailEsc}) | Order {$orderEsc} | Token {$tokenEsc}</dc:description>
    <dc:rights>Personal Social-DRM Licensed Copy — LearnVow</dc:rights>
    <meta property="learnvow:buyer-name">{$nameEsc}</meta>
    <meta property="learnvow:buyer-email">{$emailEsc}</meta>
    <meta property="learnvow:order-id">{$orderEsc}</meta>
    <meta property="learnvow:watermark-token">{$tokenEsc}</meta>
XML;
            } else {
                $extraMeta = <<<'XML'
    <dc:rights>Free / Public Domain — DRM-Free Edition (LearnVow)</dc:rights>
    <meta property="learnvow:drm-free">true</meta>
XML;
            }

            $manifestXml = implode("\n    ", $manifestItems);
            $spineXml = implode("\n    ", $spineRefs);

            $opf = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<package xmlns="http://www.idpf.org/2007/opf" unique-identifier="bookid" version="3.0">
  <metadata xmlns:dc="http://purl.org/dc/elements/1.1/">
    <dc:identifier id="bookid">{$bookUuid}</dc:identifier>
    <dc:title>{$titleEsc}</dc:title>
    <dc:creator>{$authorEsc}</dc:creator>
    <dc:language>{$lang}</dc:language>
    <meta property="dcterms:modified">{$modifiedIso}</meta>
{$extraMeta}
  </metadata>
  <manifest>
    {$manifestXml}
  </manifest>
  <spine>
    {$spineXml}
  </spine>
</package>
XML;

            $zip->addFromString('OEBPS/content.opf', $opf);
            $zip->close();

            return (string) file_get_contents($tmpFile);
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * @param  array{buyer_name: string, buyer_email: string, order_ref: string, token: string, issued_at: string}  $watermark
     */
    private function renderExLibrisXhtml(Book $book, array $watermark): string
    {
        $title = e($book->title);
        $name = e($watermark['buyer_name']);
        $email = e($watermark['buyer_email']);
        $orderRef = e($watermark['order_ref']);
        $token = e($watermark['token']);
        $issued = e($watermark['issued_at']);

        return <<<HTML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="bn">
<head>
    <meta charset="utf-8" />
    <title>Ex Libris — {$title}</title>
</head>
<body style="font-family: serif; padding: 2em; background: #FDF8EE; color: #14304A;">
    <section class="learnvow-ex-libris" style="border: 2px solid #1B5E3B; padding: 1.5em; border-radius: 12px;">
        <h1 style="color: #0D3A26; margin-top: 0;">Ex Libris — LearnVow (শেখার অঙ্গীকার)</h1>
        <p><strong>Book:</strong> {$title}</p>
        <p><strong>Licensed Reader:</strong> {$name}</p>
        <p><strong>Email / Account:</strong> {$email}</p>
        <p><strong>Order / License ID:</strong> {$orderRef}</p>
        <p><strong>Watermark Token:</strong> {$token}</p>
        <p><strong>Issued At:</strong> {$issued}</p>
        <p style="font-size: 0.85em; margin-top: 1.25em;">
            এই ডিজিটাল সংস্করণটি আপনার ব্যক্তিগত পাঠের জন্য নিবন্ধিত। লেখকের মেধাস্বত্ব রক্ষায় ফাইলটি অন্যদের সাথে শেয়ার করবেন না।
        </p>
    </section>
</body>
</html>
HTML;
    }
}
