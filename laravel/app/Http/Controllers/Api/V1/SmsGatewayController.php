<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SmsOutbox;
use App\Services\SmsGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsGatewayController extends Controller
{
    public function __construct(
        private readonly SmsGatewayService $gateway,
    ) {}

    public function ping(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'app' => config('app.name'),
            'server_time' => now()->toIso8601String(),
            'otp_enabled' => $this->gateway->isOtpGatewayEnabled(),
            'mfs_enabled' => $this->gateway->isMfsAutoVerifyEnabled(),
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_name' => ['nullable', 'string', 'max:120'],
            'battery_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_charging' => ['nullable', 'boolean'],
            'sim1_balance' => ['nullable', 'integer', 'min:0'],
            'sim2_balance' => ['nullable', 'integer', 'min:0'],
            'sim1_enabled' => ['nullable', 'boolean'],
            'sim2_enabled' => ['nullable', 'boolean'],
            'low_balance_threshold' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $info = $this->gateway->recordHeartbeat($validated);

        return response()->json([
            'status' => 'ok',
            'otp_enabled' => $info['otp_enabled'],
            'mfs_enabled' => $info['mfs_enabled'],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function pendingSms(Request $request): JsonResponse
    {
        $limit = max(1, min(10, (int) $request->query('limit', 5)));
        $includeBroadcast = $request->query('include_broadcast', '1') !== '0';
        $device = trim((string) $request->header('X-Gateway-Device', 'Android Gateway'));

        $rows = $this->gateway->claimPendingSms($limit, $device, $includeBroadcast);

        return response()->json([
            'otp_enabled' => $this->gateway->isOtpGatewayEnabled(),
            'mfs_enabled' => $this->gateway->isMfsAutoVerifyEnabled(),
            'data' => $rows->map(fn (SmsOutbox $sms): array => [
                'id' => $sms->id,
                'phone' => $sms->phone,
                'message' => $sms->message,
                'purpose' => $sms->purpose,
                'priority' => $sms->priority,
                'campaign_id' => $sms->campaign_id,
                'attempts' => $sms->attempts,
                'expires_at' => $sms->expires_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function reportSmsStatus(Request $request, SmsOutbox $sms): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:sent,failed'],
            'sim_slot' => ['nullable', 'integer', 'in:1,2'],
            'error_message' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->gateway->markSmsStatus(
            sms: $sms,
            status: (string) $validated['status'],
            simSlot: isset($validated['sim_slot']) ? (int) $validated['sim_slot'] : null,
            errorMessage: $validated['error_message'] ?? null,
            device: trim((string) $request->header('X-Gateway-Device', '')),
        );

        return response()->json([
            'data' => [
                'id' => $updated->id,
                'status' => $updated->status,
                'sim_slot' => $updated->sim_slot,
                'sent_at' => $updated->sent_at?->toIso8601String(),
            ],
        ]);
    }

    public function mfsWebhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'in:bkash,nagad'],
            'sender_address' => ['required', 'string', 'max:64'],
            'trx_id' => ['required', 'string', 'max:100'],
            'amount_poisha' => ['required', 'integer', 'min:1'],
            'sender_number' => ['nullable', 'string', 'max:32'],
            'raw_body' => ['required', 'string', 'max:2000'],
            'received_at' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $result = $this->gateway->ingestMfsSms(
                payload: $validated,
                ip: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => $result['status'],
            'log_id' => $result['log']->id,
            'trx_id' => $result['log']->trx_id,
            'matched_payment_id' => $result['matched_payment_id'],
        ]);
    }
}
