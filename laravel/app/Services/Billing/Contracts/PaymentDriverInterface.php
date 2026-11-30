<?php

namespace App\Services\Billing\Contracts;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentDriverInterface
{
    public function name(): string;

    /**
     * Initiate or submit a payment record for the given order.
     *
     * @param  array<string, mixed>  $payload
     */
    public function initiatePayment(Order $order, array $payload = []): Payment;

    /**
     * Verify cryptographic signature on incoming gateway webhook requests.
     */
    public function verifyWebhookSignature(Request $request): bool;

    /**
     * Handle a verified gateway webhook payload.
     *
     * @return array<string, mixed>
     */
    public function handleWebhook(Request $request): array;

    /**
     * Execute or mark a payment refund on the driver side.
     */
    public function refund(Payment $payment, string $reason): bool;
}
