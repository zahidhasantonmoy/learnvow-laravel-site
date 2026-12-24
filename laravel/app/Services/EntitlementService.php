<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserBook;
use Illuminate\Support\Carbon;

/**
 * Single authoritative entitlement resolver for LearnVow.
 * Used by chapter streaming, offline downloads, and book-detail CTAs.
 */
class EntitlementService
{
    public const ACCESS_NONE = 'none';

    public const ACCESS_SAMPLE = 'sample';

    public const ACCESS_OWNED = 'owned';

    public const ACCESS_PREMIUM = 'premium';

    /**
     * Resolve deterministic access level for a user and book:
     *   none | sample | owned | premium
     *
     * Subscription-sourced entitlements are ALWAYS re-validated fresh against
     * the live subscriptions table on every call — never trusted from cached plan strings.
     */
    public function resolve(?User $user, Book $book): string
    {
        // 1. Banned or suspended accounts NEVER receive content access (even free or owned).
        if ($user !== null) {
            $freshStatus = User::query()->whereKey($user->id)->value('status') ?? $user->status;
            if (in_array($freshStatus, User::BLOCKED_STATUSES, true)) {
                return self::ACCESS_NONE;
            }
        }

        // 2. Unpublished books are invisible except to their active author, Admin/Super Admin,
        //    and anyone who already holds the book.
        if ($book->status !== 'published') {
            $book->loadMissing('author');
            if ($user === null) {
                return self::ACCESS_NONE;
            }

            if ($book->author?->user_id === $user->id || $user->hasAnyRole(['admin', 'super-admin'])) {
                return self::ACCESS_OWNED;
            }

            // A reader who already holds this book keeps it. Rejection and takedown stop new
            // sales; they do not confiscate a purchase somebody has already paid for
            // (roles doc, edge case 5). A takedown here is a reversible moderation hide —
            // Admin can restore the book to published — not a destruction of the work.
            //
            // Subscription access deliberately does NOT survive: Premium is access to the
            // live catalogue, and a book pulled from the catalogue leaves it. Only a direct
            // entitlement — bought, gifted, or claimed while free — is permanent.
            if ($this->hasDirectEntitlement($user, $book)) {
                return self::ACCESS_OWNED;
            }

            return self::ACCESS_NONE;
        }

        // 3. Free / public-domain books are DRM-free and open to everyone (except blocked users above).
        if ($book->is_free || $book->is_public_domain) {
            return self::ACCESS_OWNED;
        }

        // 4. Book's own author (or Admin/Super Admin) has full preview access, including unreleased pre-orders.
        $book->loadMissing('author');
        if ($user !== null && ($book->author?->user_id === $user->id || $user->hasAnyRole(['admin', 'super-admin']))) {
            return self::ACCESS_OWNED;
        }

        // 5. Unreleased Pre-Order (S14): buyers can pre-order via checkout, but full access unlocks ON release_at.
        if ($book->isUnreleasedPreorder()) {
            return self::ACCESS_SAMPLE;
        }

        // 6. Active author free-days promotion (S12): full reading access while promo window is running.
        if ($book->hasActiveFreePromotion()) {
            return self::ACCESS_OWNED;
        }

        // 7. Guests on paid books can read sample chapters only.
        if ($user === null) {
            return self::ACCESS_SAMPLE;
        }

        // 8. Direct ownership or gift entitlement (permanent, unaffected by subscription expiry or author suspension).
        if ($this->hasDirectEntitlement($user, $book)) {
            return self::ACCESS_OWNED;
        }

        // 7. Subscription-sourced access: strictly re-validated against live subscriptions table on EVERY request.
        if ($book->is_subscription_included) {
            $activeSub = $this->findActiveSubscription($user);
            if ($activeSub !== null) {
                return self::ACCESS_PREMIUM;
            }

            // Also verify explicit subscription-sourced user_books rows against their live Subscription record.
            $subEntitlement = UserBook::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->where('source', 'subscription')
                ->active()
                ->first();

            if ($subEntitlement !== null) {
                if ($subEntitlement->subscription_id !== null) {
                    $linkedSub = Subscription::query()->find($subEntitlement->subscription_id);
                    if ($linkedSub !== null && $linkedSub->isCurrentlyActive()) {
                        return self::ACCESS_PREMIUM;
                    }
                } elseif ($subEntitlement->expires_at !== null && $subEntitlement->expires_at->isFuture()) {
                    return self::ACCESS_PREMIUM;
                }
            }
        }

        return self::ACCESS_SAMPLE;
    }

    /**
     * A permanent, non-subscription claim on this book: bought, gifted, or claimed while free.
     *
     * Kept separate from [resolve] because it is the one entitlement that outlives everything
     * else — a lapsed subscription, a suspended author, a rejected or taken-down book.
     */
    private function hasDirectEntitlement(User $user, Book $book): bool
    {
        return UserBook::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->whereIn('source', ['owned', 'gift', 'free'])
            ->active()
            ->exists();
    }

    public function hasFullAccess(?User $user, Book $book): bool
    {
        return in_array($this->resolve($user, $book), [self::ACCESS_OWNED, self::ACCESS_PREMIUM], true);
    }

    public function userCanAccessBook(User $user, Book $book): bool
    {
        return $this->hasFullAccess($user, $book);
    }

    public function findActiveSubscription(User $user): ?Subscription
    {
        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['trial', 'active', 'grace', 'cancelled'])
            ->orderByDesc('ends_at')
            ->first();

        return ($subscription !== null && $subscription->isCurrentlyActive()) ? $subscription : null;
    }

    public function findOwnershipRecord(User $user, Book $book): ?UserBook
    {
        return UserBook::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->whereIn('source', ['owned', 'gift'])
            ->active()
            ->with('order')
            ->latest('id')
            ->first();
    }

    public function grantForPaidOrder(Order $order): void
    {
        if ($order->status !== 'paid') {
            return;
        }

        if (! in_array($order->type, ['book', 'gift'], true)) {
            return;
        }

        $items = $order->items()
            ->whereNotNull('book_id')
            ->whereIn('item_type', ['ebook', 'audiobook'])
            ->get();

        foreach ($items as $item) {
            $this->grantForOrderItem($order, $item);
        }
    }

    public function grantForOrderItem(Order $order, OrderItem $item): ?UserBook
    {
        if ($order->status !== 'paid' || $item->book_id === null) {
            return null;
        }

        if (! in_array($item->item_type, ['ebook', 'audiobook'], true)) {
            return null;
        }

        if ($order->type === 'gift') {
            if ($order->recipient_user_id === null) {
                // Unlinked gift orders activate via GiftCode redemption — never grant the book to the sender.
                return null;
            }

            $targetUserId = $order->recipient_user_id;
            $source = 'gift';
        } else {
            $targetUserId = $order->user_id;
            $source = 'owned';
        }

        return UserBook::query()->updateOrCreate(
            [
                'user_id' => $targetUserId,
                'book_id' => $item->book_id,
                'source' => $source,
            ],
            [
                'order_id' => $order->id,
                'granted_by_user_id' => $source === 'gift' ? $order->user_id : null,
                'granted_at' => $order->paid_at ?? now(),
                'expires_at' => null,
                'revoked_at' => null,
            ]
        );
    }

    public function grantBook(
        User $user,
        Book $book,
        string $source,
        ?Order $order = null,
        ?int $subscriptionId = null,
        ?Carbon $expiresAt = null,
    ): UserBook {
        return UserBook::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'book_id' => $book->id,
                'source' => $source,
            ],
            [
                'order_id' => $order?->id,
                'subscription_id' => $subscriptionId,
                'granted_at' => now(),
                'expires_at' => $expiresAt,
                'revoked_at' => null,
            ]
        );
    }
}
