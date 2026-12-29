<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Follow;
use App\Models\User;
use App\Notifications\LearnVowNotification;
use App\Support\FeatureFlag;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Author Studio workflows: dashboard metrics, draft/in_review/publish lifecycle,
 * promotions (S12), pre-orders (S14), and author suspension enforcement.
 */
class AuthorStudioService
{
    public function __construct(
        private readonly AuthorEarningService $earnings,
    ) {}

    /**
     * Author Studio dashboard analytics — strictly scoped to this author only.
     *
     * @return array<string, mixed>
     */
    public function getDashboard(Author $author): array
    {
        $todayStart = now()->startOfDay();
        $monthStart = now()->startOfMonth();
        $periodMonth = now()->format('Y-m');

        $salesTodayQuery = AuthorEarning::query()
            ->where('author_id', $author->id)
            ->where('source', 'sale')
            ->where('status', '!=', 'reversed')
            ->where('created_at', '>=', $todayStart);

        $salesMonthQuery = AuthorEarning::query()
            ->where('author_id', $author->id)
            ->where('source', 'sale')
            ->where('status', '!=', 'reversed')
            ->where('created_at', '>=', $monthStart);

        $pool = $this->earnings->calculateSubscriptionPoolForAuthor($author, $periodMonth);

        $books = Book::query()
            ->where('author_id', $author->id)
            ->with(['category:id,name,name_en', 'promotions'])
            ->withCount(['chapters', 'orderItems'])
            ->latest('updated_at')
            ->get();

        return [
            'author' => [
                'id' => $author->id,
                'pen_name' => $author->pen_name,
                'pen_name_en' => $author->pen_name_en,
                'slug' => $author->slug,
                'status' => $author->status,
                'revenue_share_pct' => $author->revenue_share_pct,
            ],
            'sales_today' => [
                'count' => (clone $salesTodayQuery)->count(),
                'gross_poisha' => (int) (clone $salesTodayQuery)->sum('gross_poisha'),
                'net_poisha' => (int) (clone $salesTodayQuery)->sum('net_poisha'),
            ],
            'sales_month' => [
                'count' => (clone $salesMonthQuery)->count(),
                'gross_poisha' => (int) (clone $salesMonthQuery)->sum('gross_poisha'),
                'net_poisha' => (int) (clone $salesMonthQuery)->sum('net_poisha'),
            ],
            'earnings' => [
                'available_poisha' => $this->earnings->availableBalancePoisha($author),
                'paid_poisha' => (int) AuthorEarning::query()
                    ->where('author_id', $author->id)
                    ->where('status', 'paid')
                    ->sum('net_poisha'),
                'lifetime_net_poisha' => (int) AuthorEarning::query()
                    ->where('author_id', $author->id)
                    ->where('status', '!=', 'reversed')
                    ->sum('net_poisha'),
            ],
            'subscription_pool' => $pool,
            'books' => $books,
        ];
    }

    /**
     * Create a new draft book (or update an existing draft/rejected/published book owned by this author).
     * Authors can NEVER self-publish (`published`) or change `revenue_share_pct`.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveBook(Author $author, array $data, ?Book $book = null): Book
    {
        if ($author->status !== 'approved') {
            throw new AuthorizationException(__('author.errors.approved_author_required'));
        }

        if ($book !== null && $book->author_id !== $author->id) {
            throw new AuthorizationException(__('author.errors.not_book_owner'));
        }

        $isFree = ($book !== null && ! array_key_exists('is_free', $data))
            ? (bool) $book->is_free
            : (bool) ($data['is_free'] ?? false);
        $isPublicDomain = ($book !== null && ! array_key_exists('is_public_domain', $data))
            ? (bool) $book->is_public_domain
            : (bool) ($data['is_public_domain'] ?? false);
        if ($isPublicDomain) {
            $isFree = true;
        }

        $rawPrice = ($book !== null && ! array_key_exists('price_bdt', $data))
            ? (int) $book->price_bdt
            : (int) ($data['price_bdt'] ?? 0);
        $pricePoisha = $isFree ? 0 : max(0, $rawPrice);
        if (! $isFree && $pricePoisha <= 0) {
            throw ValidationException::withMessages([
                'price_bdt' => __('author.errors.paid_book_price_required'),
                'price_bdt_decimal' => __('author.errors.paid_book_price_required'),
            ]);
        }
        $rawBookType = ($book !== null && ! array_key_exists('book_type', $data))
            ? (string) $book->book_type
            : (string) ($data['book_type'] ?? 'ebook');
        $bookType = in_array($rawBookType, ['ebook', 'audiobook', 'both'], true)
            ? $rawBookType
            : 'ebook';
        $hasAudiobook = in_array($bookType, ['audiobook', 'both'], true);

        $isPreorder = ($book !== null && ! array_key_exists('is_preorder', $data))
            ? (bool) $book->is_preorder
            : (bool) ($data['is_preorder'] ?? false);
        $releaseAt = $isPreorder
            ? (array_key_exists('release_at', $data)
                ? (! empty($data['release_at']) ? Carbon::parse((string) $data['release_at']) : null)
                : $book?->release_at)
            : null;

        if ($isPreorder && ($releaseAt === null || $releaseAt->isPast())) {
            throw ValidationException::withMessages([
                'release_at' => __('author.errors.preorder_future_date_required'),
            ]);
        }

        $title = trim((string) $data['title']);
        $titleEn = isset($data['title_en']) && trim((string) $data['title_en']) !== ''
            ? trim((string) $data['title_en'])
            : null;

        $maxSample = (int) (app(AdminOperationsService::class)->currentSettings()['max_sample_percent'] ?? 50);

        return DB::transaction(function () use (
            $author,
            $book,
            $data,
            $title,
            $titleEn,
            $pricePoisha,
            $isFree,
            $isPublicDomain,
            $bookType,
            $hasAudiobook,
            $isPreorder,
            $releaseAt,
            $maxSample
        ): Book {
            $attributes = [
                'author_id' => $author->id,
                'category_id' => array_key_exists('category_id', $data) ? $data['category_id'] : $book?->category_id,
                'title' => $title,
                'title_en' => array_key_exists('title_en', $data) ? $titleEn : $book?->title_en,
                'description' => array_key_exists('description', $data) ? $data['description'] : $book?->description,
                'description_en' => array_key_exists('description_en', $data) ? $data['description_en'] : $book?->description_en,
                'sample_excerpt' => array_key_exists('sample_excerpt', $data) ? $data['sample_excerpt'] : $book?->sample_excerpt,
                'language' => array_key_exists('language', $data) ? ($data['language'] ?? 'bn') : ($book?->language ?? 'bn'),
                'price_bdt' => $pricePoisha,
                'is_free' => $isFree,
                'is_public_domain' => $isPublicDomain,
                'is_subscription_included' => $isFree
                    ? false
                    : (array_key_exists('is_subscription_included', $data) ? (bool) $data['is_subscription_included'] : (bool) ($book?->is_subscription_included ?? true)),
                'book_type' => $bookType,
                'has_audiobook' => $hasAudiobook,
                'sample_percent' => $isFree
                    ? 100
                    : max(5, min($maxSample, (int) (array_key_exists('sample_percent', $data) ? ($data['sample_percent'] ?? 10) : ($book?->sample_percent ?? 10)))),
                'page_count' => array_key_exists('page_count', $data)
                    ? (isset($data['page_count']) ? max(1, (int) $data['page_count']) : null)
                    : $book?->page_count,
                'published_year' => array_key_exists('published_year', $data)
                    ? (isset($data['published_year']) ? (int) $data['published_year'] : (int) now()->year)
                    : ($book?->published_year ?? (int) now()->year),
                'is_preorder' => $isPreorder,
                'release_at' => $releaseAt,
            ];

            foreach (['bd_pod', 'intl_pod', 'print_pdf'] as $printFlag) {
                if ($book === null || array_key_exists($printFlag, $data)) {
                    $attributes[$printFlag] = (bool) ($data[$printFlag] ?? false);
                }
            }

            if (! empty($data['accept_author_contract'])) {
                $attributes['author_contract_accepted_at'] = $book?->author_contract_accepted_at ?? now();
                $attributes['author_contract_version'] = 'v1.0-2026';
            }

            if (! empty($data['submit_for_review'])
                && empty($data['accept_author_contract'])
                && $book?->author_contract_accepted_at === null) {
                throw ValidationException::withMessages([
                    'accept_author_contract' => __('launch.legal.author_contract_required'),
                ]);
            }

            if ($book === null) {
                $attributes['slug'] = $this->generateUniqueSlug($titleEn ?: $title);
                $attributes['status'] = ! empty($data['submit_for_review']) ? 'in_review' : 'draft';
                $book = Book::query()->create($attributes);

                // Seed starter chapter 1 from sample_excerpt if provided so reader/preview works immediately upon approval
                if (! empty($attributes['sample_excerpt'])) {
                    $html = '<h2>'.e($title).'</h2><p>'.nl2br(e((string) $attributes['sample_excerpt'])).'</p>';
                    BookChapter::query()->create([
                        'book_id' => $book->id,
                        'chapter_number' => 1,
                        'title' => 'অধ্যায় ১',
                        'title_en' => 'Chapter 1',
                        'slug' => 'chapter-1',
                        'content_disk' => 'r2',
                        'content_html' => $html,
                        'word_count' => str_word_count(strip_tags($html)),
                        'estimated_minutes' => 3,
                        'size_bytes' => strlen($html),
                        'is_sample' => true,
                    ]);
                }
            } else {
                $wasPublished = $book->status === 'published';
                $beforeSnapshot = [
                    'status' => $book->status,
                    'title' => (string) $book->title,
                    'title_en' => $book->title_en,
                    'description' => $book->description,
                    'description_en' => $book->description_en,
                    'sample_excerpt' => $book->sample_excerpt,
                    'price_bdt' => (int) $book->price_bdt,
                    'is_free' => (bool) $book->is_free,
                    'is_public_domain' => (bool) $book->is_public_domain,
                    'is_preorder' => (bool) $book->is_preorder,
                    'release_at' => $book->release_at?->toIso8601String(),
                    'book_type' => (string) $book->book_type,
                    'sample_percent' => (int) $book->sample_percent,
                ];
                $afterSnapshot = [
                    'title' => (string) $attributes['title'],
                    'title_en' => $attributes['title_en'],
                    'description' => $attributes['description'],
                    'description_en' => $attributes['description_en'],
                    'sample_excerpt' => $attributes['sample_excerpt'],
                    'price_bdt' => (int) $attributes['price_bdt'],
                    'is_free' => (bool) $attributes['is_free'],
                    'is_public_domain' => (bool) $attributes['is_public_domain'],
                    'is_preorder' => (bool) $attributes['is_preorder'],
                    'release_at' => $attributes['release_at']?->toIso8601String(),
                    'book_type' => (string) $attributes['book_type'],
                    'sample_percent' => (int) $attributes['sample_percent'],
                ];

                $substantiveChanged = false;
                $changedFields = [];
                foreach ($afterSnapshot as $field => $newVal) {
                    if ($beforeSnapshot[$field] !== $newVal) {
                        $substantiveChanged = true;
                        $changedFields[] = $field;
                    }
                }

                // Never allow author to elevate status directly to 'published'
                if (! empty($data['submit_for_review']) && in_array($book->status, ['draft', 'rejected'], true)) {
                    $attributes['status'] = 'in_review';
                    $attributes['rejection_reason'] = null;
                } elseif ($wasPublished && $substantiveChanged) {
                    // C2-AUTH-003: substantive live edits on a published book re-enter review;
                    // existing buyers retain permanent access via user_books.
                    $attributes['status'] = 'in_review';
                }

                $book->update($attributes);

                if ($wasPublished && $substantiveChanged) {
                    AuditLog::query()->create([
                        'actor_id' => $author->user_id,
                        'action' => 'book.published_edit_queued_for_review',
                        'subject_type' => Book::class,
                        'subject_id' => $book->id,
                        'before' => $beforeSnapshot,
                        'after' => array_merge($afterSnapshot, ['status' => 'in_review', 'changed_fields' => $changedFields]),
                        'ip_address' => request()?->ip(),
                        'user_agent' => request()?->userAgent() ? mb_substr((string) request()->userAgent(), 0, 500) : null,
                    ]);
                }
            }

            if (isset($data['tag_ids']) && is_array($data['tag_ids'])) {
                $book->tags()->sync(array_map('intval', $data['tag_ids']));
            }

            return $book->fresh(['category', 'tags', 'chapters', 'files']);
        });
    }

    public function submitForReview(
        Author $author,
        Book $book,
        ?string $ip = null,
        ?string $userAgent = null,
        ?bool $contractAccepted = null,
    ): Book {
        if ($book->author_id !== $author->id) {
            throw new AuthorizationException(__('author.errors.not_book_owner'));
        }

        if (! in_array($book->status, ['draft', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'book' => __('author.errors.cannot_submit_status'),
            ]);
        }

        if ($contractAccepted !== true && $book->author_contract_accepted_at === null) {
            throw ValidationException::withMessages([
                'accept_author_contract' => __('launch.legal.author_contract_required'),
            ]);
        }

        $before = ['status' => $book->status];
        $book->forceFill([
            'status' => 'in_review',
            'rejection_reason' => null,
            'author_contract_accepted_at' => $book->author_contract_accepted_at ?? now(),
            'author_contract_version' => $book->author_contract_version ?? 'v1.0-2026',
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $author->user_id,
            'action' => 'book.submitted_for_review',
            'subject_type' => Book::class,
            'subject_id' => $book->id,
            'before' => $before,
            'after' => [
                'status' => 'in_review',
                'author_contract_version' => $book->author_contract_version,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $book->fresh();
    }

    /**
     * Admin / Super Admin approves a book in review -> status = published.
     * Author can NEVER approve their own book (enforced by BookPolicy::approve).
     */
    public function approveBook(
        Book $book,
        User $admin,
        ?string $note = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Book {
        if (Gate::forUser($admin)->denies('approve', $book)) {
            throw new AuthorizationException(__('author.errors.unauthorized_book_approval'));
        }

        $before = ['status' => $book->status, 'approved_by' => $book->approved_by];

        $book->forceFill([
            'status' => 'published',
            'approved_by' => $admin->id,
            'published_at' => $book->published_at ?? now(),
            'rejection_reason' => null,
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $admin->id,
            'action' => 'book.approved',
            'subject_type' => Book::class,
            'subject_id' => $book->id,
            'before' => $before,
            'after' => [
                'status' => 'published',
                'approved_by' => $admin->id,
                'note' => $note,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        // Notify author + followers when a book transitions to published.
        if (($before['status'] ?? null) !== 'published' && FeatureFlag::enabled('notifications')) {
            $book->loadMissing('author.user');
            $book->author?->user?->notify(new LearnVowNotification(
                event: 'book_approved',
                title: "Book Approved & Published: {$book->title}",
                body: "Congratulations! Your book \"{$book->title}\" has been approved and is now live on LearnVow.",
                actionUrl: route('books.show', ['slug' => $book->slug]),
                actionLabel: 'View Live Book',
                data: ['book_id' => $book->id, 'book_slug' => $book->slug, 'status' => 'published'],
            ));

            $followers = Follow::query()
                ->where('author_id', $book->author_id)
                ->where('notify_new_books', true)
                ->with('user')
                ->get();

            $authorName = $book->author?->pen_name ?? 'An author you follow';
            foreach ($followers as $follow) {
                $follow->user?->notify(new LearnVowNotification(
                    event: 'followed_author_new_book',
                    title: "New Book by {$authorName}: {$book->title}",
                    body: "{$authorName} just published \"{$book->title}\" on LearnVow.",
                    actionUrl: route('books.show', ['slug' => $book->slug]),
                    actionLabel: 'View Book',
                    data: ['book_id' => $book->id, 'book_slug' => $book->slug, 'author_id' => $book->author_id],
                ));
            }
        }

        return $book->fresh();
    }

    public function rejectBook(
        Book $book,
        User $admin,
        string $reason,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Book {
        if (Gate::forUser($admin)->denies('approve', $book)) {
            throw new AuthorizationException(__('author.errors.unauthorized_book_approval'));
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => __('author.errors.rejection_reason_required'),
            ]);
        }

        $before = ['status' => $book->status];

        $book->forceFill([
            'status' => 'rejected',
            'rejection_reason' => $cleanReason,
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $admin->id,
            'action' => 'book.rejected',
            'subject_type' => Book::class,
            'subject_id' => $book->id,
            'before' => $before,
            'after' => ['status' => 'rejected', 'rejection_reason' => $cleanReason],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        if (FeatureFlag::enabled('notifications')) {
            $book->loadMissing('author.user');
            $book->author?->user?->notify(new LearnVowNotification(
                event: 'book_rejected',
                title: "Book Needs Revision: {$book->title}",
                body: "Your submission \"{$book->title}\" was rejected. Reason: {$cleanReason}",
                actionUrl: route('author.books.edit', ['book' => $book->id]),
                actionLabel: 'Edit & Resubmit',
                data: ['book_id' => $book->id, 'book_slug' => $book->slug, 'status' => 'rejected', 'rejection_reason' => $cleanReason],
            ));
        }

        return $book->fresh();
    }

    /**
     * Suspend an author (Super Admin ONLY per docs/03-roles-and-permissions.md).
     * Books stop selling immediately; existing buyers KEEP permanent access to bought books.
     */
    public function suspendAuthor(
        Author $author,
        User $superAdmin,
        string $reason,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Author {
        if (! $superAdmin->isSuperAdmin() || $superAdmin->isBlocked()) {
            throw new AuthorizationException('Only Super Admin can suspend an author.');
        }

        $before = ['status' => $author->status];
        $author->forceFill([
            'status' => 'suspended',
            'rejection_reason' => trim($reason),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $superAdmin->id,
            'action' => 'author.suspended',
            'subject_type' => Author::class,
            'subject_id' => $author->id,
            'before' => $before,
            'after' => ['status' => 'suspended', 'reason' => trim($reason)],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $author->fresh();
    }

    /**
     * S12: Author Promotions (Free Days / Discount Windows) — visible to Admin in Filament.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPromotion(Author $author, Book $book, array $data): AuthorPromotion
    {
        if ($book->author_id !== $author->id) {
            throw new AuthorizationException(__('author.errors.not_book_owner'));
        }

        if ($book->status !== 'published' || $book->is_free) {
            throw ValidationException::withMessages([
                'book_id' => __('author.errors.promo_requires_published_paid_book'),
            ]);
        }

        $type = (string) ($data['type'] ?? 'discount');
        if (! in_array($type, ['free_days', 'discount'], true)) {
            throw ValidationException::withMessages(['type' => 'Invalid promotion type.']);
        }

        $startsAt = Carbon::parse((string) $data['starts_at']);
        $endsAt = Carbon::parse((string) $data['ends_at']);

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages([
                'ends_at' => __('author.errors.promo_end_after_start'),
            ]);
        }

        $discountPercent = null;
        $promoPricePoisha = null;

        if ($type === 'free_days') {
            $promoPricePoisha = 0;
            $discountPercent = 100;
        } else {
            if (isset($data['discount_percent']) && (int) $data['discount_percent'] > 0) {
                $discountPercent = max(5, min(90, (int) $data['discount_percent']));
                $promoPricePoisha = max(0, (int) $book->price_bdt - intdiv((int) $book->price_bdt * $discountPercent, 100));
            } elseif (isset($data['promo_price_poisha'])) {
                $promoPricePoisha = max(100, min((int) $book->price_bdt - 100, (int) $data['promo_price_poisha']));
            } else {
                throw ValidationException::withMessages([
                    'discount_percent' => __('author.errors.promo_discount_required'),
                ]);
            }
        }

        $status = $startsAt->lessThanOrEqualTo(now()) && $endsAt->greaterThanOrEqualTo(now())
            ? 'active'
            : 'scheduled';

        return AuthorPromotion::query()->create([
            'author_id' => $author->id,
            'book_id' => $book->id,
            'type' => $type,
            'discount_percent' => $discountPercent,
            'promo_price_poisha' => $promoPricePoisha,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => $status,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
        ]);
    }

    public function cancelPromotion(
        AuthorPromotion $promotion,
        User $actor,
        ?string $ip = null,
        ?string $userAgent = null,
    ): AuthorPromotion {
        $isOwner = $actor->isApprovedAuthor() && $promotion->author?->user_id === $actor->id;
        $isStaff = ! $actor->isBlocked() && $actor->hasAnyRole(['admin', 'super-admin']);

        if (! $isOwner && ! $isStaff) {
            throw new AuthorizationException(__('author.errors.not_book_owner'));
        }

        $promotion->update(['status' => 'cancelled']);

        AuditLog::query()->create([
            'actor_id' => $actor->id,
            'action' => 'author_promotion.cancelled',
            'subject_type' => AuthorPromotion::class,
            'subject_id' => $promotion->id,
            'before' => ['status' => 'active'],
            'after' => ['status' => 'cancelled'],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $promotion->fresh();
    }

    private function generateUniqueSlug(string $source): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'book-'.strtolower(Str::random(6));
        }

        $slug = $base;
        $counter = 2;
        while (Book::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
