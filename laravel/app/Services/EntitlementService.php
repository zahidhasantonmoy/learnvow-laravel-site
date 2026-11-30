<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\UserBook;
use Illuminate\Support\Carbon;

class EntitlementService
{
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

    public function userCanAccessBook(User $user, Book $book): bool
    {
        if ($user->status === 'banned') {
            return false;
        }

        if ($book->is_free) {
            return true;
        }

        $ownedOrGift = UserBook::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->whereIn('source', ['owned', 'gift', 'free'])
            ->active()
            ->exists();

        if ($ownedOrGift) {
            return true;
        }

        // Banned or suspended accounts are blocked from Premium access.
        if ($user->isBlocked()) {
            return false;
        }

        // Subscription-sourced access requires BOTH active entitlement and non-expired subscription.
        if (! $book->is_subscription_included) {
            return false;
        }

        if ($user->canUsePremium()) {
            return true;
        }

        $subscriptionRow = UserBook::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->where('source', 'subscription')
            ->with('subscription')
            ->active()
            ->first();

        if ($subscriptionRow !== null) {
            if ($subscriptionRow->subscription !== null) {
                return $subscriptionRow->subscription->isCurrentlyActive();
            }

            return $subscriptionRow->expires_at !== null && $subscriptionRow->expires_at->isFuture();
        }

        return false;
    }
}
