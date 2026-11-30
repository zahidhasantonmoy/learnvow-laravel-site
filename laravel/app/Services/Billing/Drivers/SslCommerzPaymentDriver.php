<?php

namespace App\Services\Billing\Drivers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Billing\Contracts\PaymentDriverInterface;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Phase 2 SSLCommerz gateway driver stub.
 * Swappable under BillingService without altering web or Flutter API clients.
 */
class SslCommerzPaymentDriver implements PaymentDriverInterface
{
    public function name(): string
    {
        return 'sslcommerz';
    }

    public function initiatePayment(Order $order, array $payload = []): Payment
    {
        throw new RuntimeException('SSLCommerz gateway is disabled at launch; use the manual TrxID payment driver.');
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $secret = (string) config('learnvow.payments.sslcommerz.webhook_secret', '');
        if ($secret === '') {
            return false;
        }

        $providedSignature = (string) ($request->header('X-LearnVow-Signature') ?: $request->input('verify_sign', ''));
        if ($providedSignature === '') {
            return false;
        }

        $computed = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($computed, $providedSignature);
    }

    public function handleWebhook(Request $request): array
    {
        // Intentionally empty stub for Phase 2 SSLCommerz IPN processing.
        return [
            'driver' => $this->name(),
            'handled' => false,
            'status' => 'stub_acknowledged',
        ];
    }

    public function refund(Payment $payment, string $reason): bool
    {
        return false;
    }
}
