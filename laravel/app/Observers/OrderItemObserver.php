<?php

namespace App\Observers;

use App\Models\OrderItem;
use App\Services\EntitlementService;

class OrderItemObserver
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function created(OrderItem $item): void
    {
        $order = $item->order;

        if ($order !== null && $order->status === 'paid') {
            $this->entitlements->grantForOrderItem($order, $item);
        }
    }
}
