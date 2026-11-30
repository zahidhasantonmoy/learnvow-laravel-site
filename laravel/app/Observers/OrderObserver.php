<?php

namespace App\Observers;

use App\Models\Order;
use App\Services\EntitlementService;

class OrderObserver
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function saved(Order $order): void
    {
        if ($order->status === 'paid' && ($order->wasRecentlyCreated || $order->wasChanged('status'))) {
            $this->entitlements->grantForPaidOrder($order);
        }
    }
}
