<?php

namespace App\Services\Billing\Drivers;

use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Billing\Contracts\PaymentDriverInterface;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ManualPaymentDriver implements PaymentDriverInterface
{
    public function name(): string
    {
        return 'manual';
    }

    public function initiatePayment(Order $order, array $payload = []): Payment
    {
        $rawTrxId = (string) ($payload['trx_id'] ?? '');
        $normalizedTrxId = strtoupper(preg_replace('/\s+/', '', trim($rawTrxId)) ?? '');

        if ($normalizedTrxId === '') {
            throw ValidationException::withMessages([
                'trx_id' => __('billing.errors.trx_id_required'),
            ]);
        }

        $provider = strtolower(trim((string) ($payload['provider'] ?? 'bkash')));
        if (! in_array($provider, ['bkash', 'nagad'], true)) {
            throw ValidationException::withMessages([
                'provider' => __('billing.errors.invalid_provider'),
            ]);
        }

        $amountPoisha = (int) ($payload['amount_poisha'] ?? 0);
        if ($amountPoisha <= 0) {
            throw ValidationException::withMessages([
                'amount_poisha' => __('billing.errors.invalid_amount'),
            ]);
        }

        // Duplicate TrxID detection: flag original record + write audit_logs + return friendly validation error.
        $existing = Payment::query()->where('trx_id', $normalizedTrxId)->first();
        if ($existing !== null) {
            $existing->forceFill([
                'duplicate_trx_flagged' => true,
                'duplicate_attempts_count' => $existing->duplicate_attempts_count + 1,
                'meta' => array_merge($existing->meta ?? [], [
                    'last_duplicate_attempt_at' => now()->toIso8601String(),
                    'last_duplicate_attempt_order_id' => $order->id,
                    'last_duplicate_attempt_user_id' => $order->user_id,
                ]),
            ])->save();

            AuditLog::query()->create([
                'actor_id' => $order->user_id,
                'action' => 'payment.duplicate_trx_attempt',
                'subject_type' => Payment::class,
                'subject_id' => $existing->id,
                'before' => ['trx_id' => $normalizedTrxId, 'duplicate_attempts_count' => $existing->duplicate_attempts_count - 1],
                'after' => [
                    'trx_id' => $normalizedTrxId,
                    'attempted_order_id' => $order->id,
                    'duplicate_attempts_count' => $existing->duplicate_attempts_count,
                ],
                'ip_address' => $payload['ip'] ?? null,
                'user_agent' => $payload['user_agent'] ?? null,
            ]);

            throw ValidationException::withMessages([
                'trx_id' => __('billing.errors.duplicate_trx_id'),
            ]);
        }

        $amountMismatch = $amountPoisha !== (int) $order->total_poisha;

        try {
            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'method' => 'manual',
                'provider' => $provider,
                'sender_number' => isset($payload['sender_number']) ? trim((string) $payload['sender_number']) : null,
                'trx_id' => $normalizedTrxId,
                'amount_poisha' => $amountPoisha,
                'fee_poisha' => (int) $order->fee_poisha,
                'currency' => $order->currency ?: 'BDT',
                'status' => 'submitted',
                'duplicate_trx_flagged' => false,
                'duplicate_attempts_count' => 0,
                'amount_mismatch' => $amountMismatch,
                'meta' => [
                    'submitted_at' => now()->toIso8601String(),
                    'expected_order_total_poisha' => (int) $order->total_poisha,
                    'driver' => $this->name(),
                ],
            ]);
        } catch (QueryException $e) {
            // Race-condition safety net for DB UNIQUE constraint on payments.trx_id
            if (str_contains(strtolower($e->getMessage()), 'trx_id') || str_contains(strtolower($e->getMessage()), 'unique')) {
                throw ValidationException::withMessages([
                    'trx_id' => __('billing.errors.duplicate_trx_id'),
                ]);
            }

            throw $e;
        }

        $order->forceFill([
            'status' => 'payment_submitted',
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $order->user_id,
            'action' => 'payment.manual_submitted',
            'subject_type' => Payment::class,
            'subject_id' => $payment->id,
            'before' => null,
            'after' => [
                'order_id' => $order->id,
                'provider' => $provider,
                'trx_id' => $normalizedTrxId,
                'amount_poisha' => $amountPoisha,
                'amount_mismatch' => $amountMismatch,
                'status' => 'submitted',
            ],
            'ip_address' => $payload['ip'] ?? null,
            'user_agent' => $payload['user_agent'] ?? null,
        ]);

        return $payment;
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        return false;
    }

    public function handleWebhook(Request $request): array
    {
        return [
            'driver' => $this->name(),
            'handled' => false,
            'message' => 'Manual payment driver does not accept automated webhooks.',
        ];
    }

    public function refund(Payment $payment, string $reason): bool
    {
        // Launch manual refund is executed externally via original bKash/Nagad Send Money.
        $payment->forceFill([
            'status' => 'refunded',
            'meta' => array_merge($payment->meta ?? [], [
                'manual_refund_reason' => $reason,
                'manual_refund_recorded_at' => now()->toIso8601String(),
            ]),
        ])->save();

        return true;
    }
}
