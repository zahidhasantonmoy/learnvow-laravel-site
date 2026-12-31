<?php

namespace App\Services\Bot;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Server-side Meta Conversions API (CAPI) sender for Purchase, InitiateCheckout,
 * and CompleteRegistration events. Safely no-ops until META_PIXEL_ID is configured.
 */
class MetaConversionsApiService
{
    public function isConfigured(): bool
    {
        return (bool) config('bot.capi.enabled', true)
            && trim((string) config('bot.capi.pixel_id', '')) !== ''
            && trim((string) config('bot.capi.access_token', '')) !== '';
    }

    /**
     * @param  array<string, mixed>  $customData
     */
    public function sendEvent(string $eventName, ?User $user, string $eventId, array $customData = [], ?string $sourceUrl = null): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $pixelId = trim((string) config('bot.capi.pixel_id'));
        $token = trim((string) config('bot.capi.access_token'));
        $version = trim((string) config('bot.meta.graph_version', 'v22.0'), '/');

        $userData = [];
        if ($user !== null) {
            if (! empty($user->email)) {
                $userData['em'] = [hash('sha256', mb_strtolower(trim($user->email)))];
            }
            if (! empty($user->phone)) {
                $digits = preg_replace('/\D+/', '', (string) $user->phone) ?: '';
                if ($digits !== '') {
                    $userData['ph'] = [hash('sha256', $digits)];
                }
            }
            $userData['external_id'] = [hash('sha256', (string) $user->id)];
        }

        $payload = [
            'data' => [[
                'event_name' => $eventName,
                'event_time' => time(),
                'event_id' => $eventId,
                'action_source' => 'website',
                'event_source_url' => $sourceUrl ?: 'https://vynixcore.top',
                'user_data' => $userData,
                'custom_data' => $customData,
            ]],
        ];

        $testCode = trim((string) config('bot.capi.test_event_code', ''));
        if ($testCode !== '') {
            $payload['test_event_code'] = $testCode;
        }

        try {
            $resp = Http::timeout(8)->post(
                "https://graph.facebook.com/{$version}/{$pixelId}/events?access_token=".urlencode($token),
                $payload
            );

            if (! $resp->successful()) {
                Log::warning('Meta CAPI event failed', [
                    'event' => $eventName,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 300),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::debug('Meta CAPI exception', ['event' => $eventName, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function trackPurchase(Order $order, ?User $user): bool
    {
        return $this->sendEvent(
            'Purchase',
            $user,
            'order_paid_'.$order->order_number,
            [
                'currency' => 'BDT',
                'value' => round(((int) $order->total_poisha) / 100, 2),
                'order_id' => $order->order_number,
                'content_type' => 'product',
            ],
            "https://vynixcore.top/orders/{$order->id}"
        );
    }
}
