<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\WelcomeAndVerifyEmailNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

class EmailVerificationService
{
    public const CODE_TTL_MINUTES = 60;

    public const MAX_FAILED_ATTEMPTS = 5;

    /**
     * Generate a 6-digit code, store its hash on the user, and send the welcome + verification email.
     */
    public function sendWelcomeAndVerification(User $user): ?string
    {
        if (empty($user->email)) {
            return null;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'email_verification_code_hash' => Hash::make($code),
            'email_verification_expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
        ])->save();

        Cache::forget($this->attemptsKey($user));

        try {
            $user->notify(new WelcomeAndVerifyEmailNotification($code, self::CODE_TTL_MINUTES));
        } catch (Throwable $e) {
            Log::warning('Failed to send welcome/verification email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }

        return $code;
    }

    public function verifyCode(User $user, string $rawCode, ?string $ip = null, ?string $userAgent = null): bool
    {
        $code = preg_replace('/\D+/', '', trim($rawCode)) ?: '';

        if ($user->email_verified_at !== null) {
            return true;
        }

        if ($code === '' || empty($user->email_verification_code_hash)) {
            return false;
        }

        if ($user->email_verification_expires_at !== null && $user->email_verification_expires_at->isPast()) {
            return false;
        }

        $attempts = (int) Cache::get($this->attemptsKey($user), 0);
        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, (string) $user->email_verification_code_hash)) {
            $nextAttempts = $attempts + 1;
            Cache::put($this->attemptsKey($user), $nextAttempts, now()->addMinutes(self::CODE_TTL_MINUTES));
            if ($nextAttempts >= self::MAX_FAILED_ATTEMPTS) {
                $user->forceFill([
                    'email_verification_code_hash' => null,
                    'email_verification_expires_at' => null,
                ])->save();
            }

            return false;
        }

        Cache::forget($this->attemptsKey($user));
        $this->markVerified($user, 'code', $ip, $userAgent);

        return true;
    }

    public function verifySignedHash(User $user, string $hash, ?string $ip = null, ?string $userAgent = null): bool
    {
        if (empty($user->email)) {
            return false;
        }

        if (! hash_equals(sha1(mb_strtolower((string) $user->email)), $hash)) {
            return false;
        }

        if ($user->email_verified_at === null) {
            $this->markVerified($user, 'signed_link', $ip, $userAgent);
        }

        return true;
    }

    private function markVerified(User $user, string $method, ?string $ip, ?string $userAgent): void
    {
        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_code_hash' => null,
            'email_verification_expires_at' => null,
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'email.verified',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => ['email_verified_at' => null],
            'after' => ['method' => $method, 'email' => $user->email],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        app(ReferralService::class)->awardPendingReferralForUser($user, $ip, $userAgent);
    }

    private function attemptsKey(User $user): string
    {
        return 'learnvow:email_verify_attempts:'.$user->id;
    }
}
