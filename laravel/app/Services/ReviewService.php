<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use App\Models\UserBook;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function hasReviewEntitlement(User $user, Book $book): bool
    {
        if ($user->isBlocked() || $book->status !== 'published') {
            return false;
        }

        if ($book->is_free || $book->is_public_domain) {
            return true;
        }

        $access = $this->entitlements->resolve($user, $book);

        return in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true);
    }

    public function submitReview(
        User $user,
        Book $book,
        int $rating,
        ?string $title = null,
        ?string $body = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Review {
        if (! $this->hasReviewEntitlement($user, $book)) {
            throw new AuthorizationException(__('engagement.reviews.entitlement_required'));
        }

        if ($rating < 1 || $rating > 5) {
            throw ValidationException::withMessages([
                'rating' => 'Rating must be between 1 and 5 stars.',
            ]);
        }

        $alreadyReviewed = Review::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->exists();

        if ($alreadyReviewed) {
            throw ValidationException::withMessages([
                'review' => __('engagement.reviews.already_reviewed'),
            ]);
        }

        $isVerifiedPurchase = UserBook::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->whereIn('source', ['owned', 'gift'])
            ->active()
            ->exists();

        return DB::transaction(function () use ($user, $book, $rating, $title, $body, $isVerifiedPurchase, $ip, $userAgent): Review {
            $review = Review::query()->create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'rating' => $rating,
                'title' => $title !== null && trim($title) !== '' ? trim($title) : null,
                'body' => $body !== null && trim($body) !== '' ? trim($body) : null,
                'status' => 'published',
                'is_verified_purchase' => $isVerifiedPurchase,
            ]);

            $this->recalculateBookRating($book);

            AuditLog::query()->create([
                'actor_id' => $user->id,
                'action' => 'review.created',
                'subject_type' => Review::class,
                'subject_id' => $review->id,
                'before' => null,
                'after' => [
                    'book_id' => $book->id,
                    'rating' => $rating,
                    'status' => 'published',
                    'is_verified_purchase' => $isVerifiedPurchase,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            return $review->fresh(['user:id,name', 'book:id,title,title_en,slug']);
        });
    }

    public function replyToReview(
        Review $review,
        User $authorUser,
        string $reply,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Review {
        if (Gate::forUser($authorUser)->denies('reply', $review)) {
            throw new AuthorizationException('Only the approved author of this book may reply.');
        }

        $cleanReply = trim($reply);
        if ($cleanReply === '') {
            throw ValidationException::withMessages([
                'author_reply' => 'Reply cannot be empty.',
            ]);
        }

        $before = ['author_reply' => $review->author_reply];

        $review->forceFill([
            'author_reply' => $cleanReply,
            'author_replied_at' => now(),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $authorUser->id,
            'action' => 'review.author_replied',
            'subject_type' => Review::class,
            'subject_id' => $review->id,
            'before' => $before,
            'after' => ['author_reply' => $cleanReply],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $review->fresh(['user:id,name', 'book:id,title,title_en,slug']);
    }

    public function recalculateBookRating(Book $book): void
    {
        $stats = Review::query()
            ->where('book_id', $book->id)
            ->where('status', 'published')
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $book->forceFill([
            'rating_count' => (int) ($stats->cnt ?? 0),
            'rating_avg' => round((float) ($stats->avg_rating ?? 0), 2),
        ])->save();
    }
}
