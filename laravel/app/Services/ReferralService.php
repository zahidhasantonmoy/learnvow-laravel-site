<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Device;
use App\Models\Referral;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\User;
use App\Notifications\LearnVowNotification;
use App\Support\FeatureFlag;
use Illuminate\Support\Facades\DB;

/**
 * Referral engine (S5/S6):
 * - Unique invite code per user
 * - Both referrer and referee receive 7 days of LearnVow Premium on signup via code
 * - Abuse guards: monthly reward cap, phone uniqueness, device uniqueness, no self-referral
 */
class ReferralService
{
    public function __construct(
        private readonly BillingService $billing,
    ) {}

    public function applyReferralOnSignup(
        User $referee,
        ?string $rawCode,
        ?string $deviceId = null,
        ?string $ip = null,
        ?string $userAgent = null,
        bool $awardImmediately = true,
    ): ?Referral {
        if (! FeatureFlag::enabled('referrals') || $rawCode === null || trim($rawCode) === '') {
            return null;
        }

        $code = strtoupper(trim($rawCode));
        $referrer = User::query()->where('referral_code', $code)->first();

        if ($referrer === null || $referrer->id === $referee->id || $referrer->isBlocked()) {
            return null;
        }

        if (Referral::query()->where('referee_id', $referee->id)->exists()) {
            return null;
        }

        $rewardDays = max(1, (int) config('learnvow.referrals.reward_days', 7));
        $monthlyCap = max(1, (int) config('learnvow.referrals.monthly_cap', 5));

        $rejectionReason = $this->detectAbuse($referrer, $referee, $deviceId, $monthlyCap);

        return DB::transaction(function () use (
            $referrer,
            $referee,
            $code,
            $rewardDays,
            $deviceId,
            $rejectionReason,
            $ip,
            $userAgent,
            $awardImmediately
        ): Referral {
            if ($rejectionReason !== null) {
                $rejected = Referral::query()->create([
                    'referrer_id' => $referrer->id,
                    'referee_id' => $referee->id,
                    'referral_code' => $code,
                    'reward_days' => 0,
                    'referee_phone' => $referee->phone,
                    'device_id' => $deviceId,
                    'status' => 'rejected',
                    'rejection_reason' => $rejectionReason,
                    'rewarded_at' => null,
                ]);

                AuditLog::query()->create([
                    'actor_id' => $referee->id,
                    'action' => 'referral.rejected',
                    'subject_type' => Referral::class,
                    'subject_id' => $rejected->id,
                    'before' => null,
                    'after' => [
                        'referrer_id' => $referrer->id,
                        'reason' => $rejectionReason,
                    ],
                    'ip_address' => $ip,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                ]);

                return $rejected;
            }

            $referee->forceFill(['referred_by_user_id' => $referrer->id])->save();

            if (! $awardImmediately) {
                return Referral::query()->create([
                    'referrer_id' => $referrer->id,
                    'referee_id' => $referee->id,
                    'referral_code' => $code,
                    'reward_days' => $rewardDays,
                    'referee_phone' => $referee->phone,
                    'device_id' => $deviceId,
                    'status' => 'pending',
                    'rejection_reason' => null,
                    'rewarded_at' => null,
                ]);
            }

            $referral = Referral::query()->create([
                'referrer_id' => $referrer->id,
                'referee_id' => $referee->id,
                'referral_code' => $code,
                'reward_days' => $rewardDays,
                'referee_phone' => $referee->phone,
                'device_id' => $deviceId,
                'status' => 'rewarded',
                'rejection_reason' => null,
                'rewarded_at' => now(),
            ]);

            $this->grantBonusPremiumDays($referrer, $rewardDays, "Referral bonus for inviting {$referee->name}");
            $this->grantBonusPremiumDays($referee, $rewardDays, "Welcome referral bonus via code {$code}");

            AuditLog::query()->create([
                'actor_id' => $referee->id,
                'action' => 'referral.rewarded',
                'subject_type' => Referral::class,
                'subject_id' => $referral->id,
                'before' => null,
                'after' => [
                    'referrer_id' => $referrer->id,
                    'referee_id' => $referee->id,
                    'reward_days' => $rewardDays,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            if (FeatureFlag::enabled('notifications')) {
                $referrer->notify(new LearnVowNotification(
                    event: 'referral_rewarded',
                    title: "You earned {$rewardDays} days of LearnVow Premium!",
                    body: "{$referee->name} signed up with your invite code ({$code}). Both accounts received {$rewardDays} free days of Premium.",
                    actionUrl: route('referrals.index'),
                    actionLabel: 'View Referral Dashboard',
                    data: ['referral_id' => $referral->id, 'reward_days' => $rewardDays],
                ));

                $referee->notify(new LearnVowNotification(
                    event: 'referral_rewarded',
                    title: "Welcome! {$rewardDays} days of LearnVow Premium unlocked",
                    body: "You joined with {$referrer->name}'s invite code ({$code}) and received {$rewardDays} free days of LearnVow Premium.",
                    actionUrl: route('subscription.show'),
                    actionLabel: 'Explore Premium',
                    data: ['referral_id' => $referral->id, 'reward_days' => $rewardDays],
                ));
            }

            return $referral;
        });
    }

    /**
     * Award a pending referral once the referee completes email or phone verification.
     */
    public function awardPendingReferralForUser(User $referee, ?string $ip = null, ?string $userAgent = null): ?Referral
    {
        if (! FeatureFlag::enabled('referrals')) {
            return null;
        }

        return DB::transaction(function () use ($referee, $ip, $userAgent): ?Referral {
            $pending = Referral::query()
                ->where('referee_id', $referee->id)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($pending === null) {
                return null;
            }

            $referrer = User::query()->find($pending->referrer_id);
            if ($referrer === null || $referrer->isBlocked()) {
                $pending->forceFill(['status' => 'rejected', 'rejection_reason' => 'referrer_unavailable', 'reward_days' => 0])->save();

                return $pending;
            }

            $monthlyCap = max(1, (int) config('learnvow.referrals.monthly_cap', 5));
            $rejectionReason = $this->detectAbuse($referrer, $referee, $pending->device_id, $monthlyCap);
            if ($rejectionReason !== null) {
                $pending->forceFill(['status' => 'rejected', 'rejection_reason' => $rejectionReason, 'reward_days' => 0])->save();

                return $pending;
            }

            $rewardDays = max(1, (int) ($pending->reward_days ?: config('learnvow.referrals.reward_days', 7)));
            $pending->forceFill([
                'status' => 'rewarded',
                'reward_days' => $rewardDays,
                'rewarded_at' => now(),
            ])->save();

            $this->grantBonusPremiumDays($referrer, $rewardDays, "Referral bonus for inviting {$referee->name}");
            $this->grantBonusPremiumDays($referee, $rewardDays, "Welcome referral bonus via code {$pending->referral_code}");

            AuditLog::query()->create([
                'actor_id' => $referee->id,
                'action' => 'referral.rewarded',
                'subject_type' => Referral::class,
                'subject_id' => $pending->id,
                'before' => ['status' => 'pending'],
                'after' => [
                    'referrer_id' => $referrer->id,
                    'referee_id' => $referee->id,
                    'reward_days' => $rewardDays,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            return $pending;
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardForUser(User $user): array
    {
        $code = $user->ensureReferralCode();
        $rewardDays = max(1, (int) config('learnvow.referrals.reward_days', 7));
        $monthlyCap = max(1, (int) config('learnvow.referrals.monthly_cap', 5));

        $referrals = Referral::query()
            ->where('referrer_id', $user->id)
            ->with('referee:id,name,created_at')
            ->latest('id')
            ->get();

        $monthlyUsed = $referrals
            ->filter(fn (Referral $r): bool => $r->status === 'rewarded' && $r->created_at?->gte(now()->startOfMonth()))
            ->count();

        $totalRewarded = $referrals->where('status', 'rewarded')->count();
        $totalBonusDays = (int) $referrals->where('status', 'rewarded')->sum('reward_days');

        return [
            'referral_code' => $code,
            'invite_url' => route('login', ['ref' => $code]),
            'reward_days' => $rewardDays,
            'monthly_cap' => $monthlyCap,
            'monthly_used' => $monthlyUsed,
            'total_rewarded' => $totalRewarded,
            'total_bonus_days' => $totalBonusDays,
            'referrals' => $referrals,
        ];
    }

    private function detectAbuse(User $referrer, User $referee, ?string $deviceId, int $monthlyCap): ?string
    {
        $monthlyCount = Referral::query()
            ->where('referrer_id', $referrer->id)
            ->where('status', 'rewarded')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        if ($monthlyCount >= $monthlyCap) {
            return 'monthly_cap_reached';
        }

        if ($referee->phone !== null && trim($referee->phone) !== '') {
            if ($referrer->phone !== null && $referrer->phone === $referee->phone) {
                return 'duplicate_phone';
            }

            $phoneUsed = Referral::query()
                ->where('referee_phone', $referee->phone)
                ->where('status', 'rewarded')
                ->exists();

            if ($phoneUsed) {
                return 'duplicate_phone';
            }
        }

        if ($deviceId !== null && trim($deviceId) !== '') {
            $referrerUsedDevice = Device::query()
                ->where('user_id', $referrer->id)
                ->where('device_id', $deviceId)
                ->exists();

            if ($referrerUsedDevice) {
                return 'duplicate_device';
            }

            $deviceRewardedBefore = Referral::query()
                ->where('device_id', $deviceId)
                ->where('status', 'rewarded')
                ->exists();

            if ($deviceRewardedBefore) {
                return 'duplicate_device';
            }
        }

        return null;
    }

    private function grantBonusPremiumDays(User $user, int $days, string $reason): Subscription
    {
        $plan = $this->billing->defaultPremiumPlan();
        $now = now();

        $existing = Subscription::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['trial', 'active', 'grace'])
            ->latest('ends_at')
            ->first();

        if ($existing !== null && $existing->ends_at !== null && $existing->ends_at->isFuture()) {
            $existing->forceFill([
                'ends_at' => $existing->ends_at->copy()->addDays($days),
                'grace_ends_at' => null,
            ])->save();
            $subscription = $existing;
        } else {
            $subscription = Subscription::query()->create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => $now,
                'ends_at' => $now->copy()->addDays($days),
                'auto_renew' => false,
                'auto_renew_from_wallet' => false,
            ]);
        }

        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'event_type' => 'referral_bonus',
            'payload' => [
                'days' => $days,
                'reason' => $reason,
            ],
            'occurred_at' => $now,
        ]);

        $user->forceFill(['plan' => 'premium'])->save();

        return $subscription->fresh();
    }
}
