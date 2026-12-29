<?php

namespace App\Services;

use App\Exceptions\AccountBlockedException;
use App\Exceptions\OtpCooldownException;
use App\Jobs\SendOtpJob;
use App\Models\Device;
use App\Models\OtpCode;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public const OTP_RESEND_COOLDOWN_SECONDS = 180; // 3 minutes

    public const OTP_MAX_PER_HOUR = 3;

    public const OTP_MAX_PER_DAY = 5;

    public function __construct(
        private readonly DeviceService $devices,
    ) {}

    public function requestOtp(string $rawPhone, ?string $ipAddress = null, string $purpose = 'auth'): OtpCode
    {
        $phone = PhoneNormalizer::normalize($rawPhone);

        if ($purpose === 'auth') {
            $existingUser = User::query()->where('phone', $phone)->first();
            if ($existingUser !== null && $existingUser->isBlocked()) {
                throw new AccountBlockedException($existingUser->status);
            }
        }

        $recentOtp = OtpCode::query()
            ->where('phone', $phone)
            ->latest('id')
            ->first();

        if ($recentOtp !== null && $recentOtp->created_at !== null) {
            $elapsed = (int) $recentOtp->created_at->diffInSeconds(now());
            if ($elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
                throw new OtpCooldownException(max(1, self::OTP_RESEND_COOLDOWN_SECONDS - $elapsed));
            }
        }

        $hourlyCount = OtpCode::query()
            ->where('phone', $phone)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($hourlyCount >= self::OTP_MAX_PER_HOUR) {
            throw ValidationException::withMessages([
                'phone' => [app()->getLocale() === 'bn'
                    ? '১ ঘণ্টায় সর্বোচ্চ ৩ বার OTP পাঠানো যায়। অনুগ্রহ করে কিছুক্ষণ পর চেষ্টা করুন।'
                    : 'Maximum 3 OTP requests per hour reached for this number. Please try again later.'],
            ]);
        }

        $dailyCount = OtpCode::query()
            ->where('phone', $phone)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        if ($dailyCount >= self::OTP_MAX_PER_DAY) {
            throw ValidationException::withMessages([
                'phone' => [app()->getLocale() === 'bn'
                    ? 'আজকের জন্য সর্বোচ্চ ৫ বার OTP পাঠানো হয়ে গেছে। আগামীকাল আবার চেষ্টা করুন অথবা Google/Email ব্যবহার করুন।'
                    : 'Daily limit of 5 OTP requests reached for this number. Please try tomorrow or use Google/Email.'],
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = DB::transaction(function () use ($phone, $code, $ipAddress, $purpose): OtpCode {
            OtpCode::query()
                ->where('phone', $phone)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            return OtpCode::query()->create([
                'phone' => $phone,
                'code_hash' => Hash::make($code),
                'purpose' => $purpose,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(OtpCode::TTL_MINUTES),
                'ip_address' => $ipAddress,
            ]);
        });

        SendOtpJob::dispatch($phone, $code, $purpose, app()->getLocale());

        return $otp;
    }

    public function verifyPhoneForUser(User $user, string $rawPhone, string $code, ?string $ip = null, ?string $userAgent = null): User
    {
        $phone = PhoneNormalizer::normalize($rawPhone);

        $takenByOther = User::query()
            ->where('phone', $phone)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($takenByOther) {
            throw ValidationException::withMessages([
                'phone' => [__('auth.phone_taken')],
            ]);
        }

        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', 'phone_verify')
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($otp === null || $otp->isExpired()) {
            throw ValidationException::withMessages([
                'code' => [__('auth.otp_expired')],
            ]);
        }

        if ($otp->hasExceededAttempts()) {
            throw ValidationException::withMessages([
                'code' => [__('auth.otp_attempts_exceeded')],
            ]);
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');

            throw ValidationException::withMessages([
                'code' => [__('auth.otp_invalid')],
            ]);
        }

        return DB::transaction(function () use ($user, $phone, $otp, $ip, $userAgent): User {
            $otp->update(['consumed_at' => now()]);

            $user->forceFill([
                'phone' => $phone,
                'phone_verified_at' => now(),
            ])->save();

            \App\Models\AuditLog::query()->create([
                'actor_id' => $user->id,
                'action' => 'phone.verified',
                'subject_type' => User::class,
                'subject_id' => $user->id,
                'before' => ['phone_verified_at' => null],
                'after' => ['phone' => $phone],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            app(ReferralService::class)->awardPendingReferralForUser($user, $ip, $userAgent);

            return $user->fresh();
        });
    }

    /**
     * @return array{user: User, device: Device, is_new_user: bool}
     */
    public function verifyOtp(
        string $rawPhone,
        string $code,
        string $deviceId,
        ?string $deviceName = null,
        string $platform = 'web',
        ?string $userAgent = null,
        ?string $name = null,
        ?string $referralCode = null,
    ): array {
        $phone = PhoneNormalizer::normalize($rawPhone);

        $otp = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', 'auth')
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($otp === null || $otp->isExpired()) {
            throw ValidationException::withMessages([
                'code' => [__('auth.otp_expired')],
            ]);
        }

        if ($otp->hasExceededAttempts()) {
            throw ValidationException::withMessages([
                'code' => [__('auth.otp_attempts_exceeded')],
            ]);
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');

            throw ValidationException::withMessages([
                'code' => [__('auth.otp_invalid')],
            ]);
        }

        $existingUser = User::query()->where('phone', $phone)->first();
        if ($existingUser !== null && $existingUser->isBlocked()) {
            throw new AccountBlockedException($existingUser->status);
        }

        return DB::transaction(function () use ($otp, $phone, $existingUser, $deviceId, $deviceName, $platform, $userAgent, $name, $referralCode): array {
            $isNew = $existingUser === null;

            if ($isNew) {
                $user = User::query()->create([
                    'name' => $name && trim($name) !== '' ? trim($name) : 'Reader '.substr($phone, -4),
                    'phone' => $phone,
                    'phone_verified_at' => now(),
                    'locale' => app()->getLocale(),
                    'country' => 'BD',
                    'plan' => 'free',
                    'status' => 'active',
                ]);
                $user->assignRole('reader');
                $user->ensureReferralCode();
            } else {
                $user = $existingUser;
                if ($user->phone_verified_at === null) {
                    $user->forceFill(['phone_verified_at' => now()])->save();
                }
                if ($user->roles()->count() === 0) {
                    $user->assignRole('reader');
                }
            }

            $device = $this->devices->registerOrTouch($user, $deviceId, $deviceName, $platform, $userAgent);
            $otp->update(['consumed_at' => now()]);

            if ($isNew && $referralCode !== null && trim($referralCode) !== '') {
                app(ReferralService::class)->applyReferralOnSignup(
                    referee: $user,
                    rawCode: $referralCode,
                    deviceId: $deviceId,
                    userAgent: $userAgent,
                );
                $user->refresh();
            }

            return [
                'user' => $user,
                'device' => $device,
                'is_new_user' => $isNew,
            ];
        });
    }

    /**
     * Optional email + password login alternate.
     *
     * @return array{user: User, device: Device}
     */
    public function loginWithEmail(
        string $email,
        string $password,
        string $deviceId,
        ?string $deviceName = null,
        string $platform = 'web',
        ?string $userAgent = null,
    ): array {
        $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($user === null || $user->password === null || ! Hash::check($password, $user->password)) {
            event(new \Illuminate\Auth\Events\Failed('web', $user, ['email' => mb_strtolower(trim($email))]));

            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if ($user->isBlocked()) {
            throw new AccountBlockedException($user->status);
        }

        if ($user->roles()->count() === 0) {
            $user->assignRole('reader');
        }

        $device = $this->devices->registerOrTouch($user, $deviceId, $deviceName, $platform, $userAgent);

        return ['user' => $user, 'device' => $device];
    }

    /**
     * Optional email + password registration alternate (one account per phone number enforced).
     *
     * @return array{user: User, device: Device}
     */
    public function registerWithEmail(
        string $name,
        string $email,
        string $password,
        ?string $rawPhone,
        string $deviceId,
        ?string $deviceName = null,
        string $platform = 'web',
        ?string $userAgent = null,
        ?string $referralCode = null,
    ): array {
        $normalizedEmail = mb_strtolower(trim($email));
        $normalizedPhone = $rawPhone !== null && trim($rawPhone) !== ''
            ? PhoneNormalizer::normalize($rawPhone)
            : null;

        if ($normalizedPhone !== null && User::query()->where('phone', $normalizedPhone)->exists()) {
            throw ValidationException::withMessages([
                'phone' => [__('auth.phone_taken')],
            ]);
        }

        if (User::query()->where('email', $normalizedEmail)->exists()) {
            throw ValidationException::withMessages([
                'email' => [__('auth.email_taken')],
            ]);
        }

        $result = DB::transaction(function () use ($name, $normalizedEmail, $password, $normalizedPhone, $deviceId, $deviceName, $platform, $userAgent, $referralCode): array {
            $user = User::query()->create([
                'name' => trim($name),
                'email' => $normalizedEmail,
                'phone' => $normalizedPhone,
                'password' => Hash::make($password),
                'locale' => app()->getLocale(),
                'country' => 'BD',
                'plan' => 'free',
                'status' => 'active',
            ]);

            $user->assignRole('reader');
            $user->ensureReferralCode();

            $device = $this->devices->registerOrTouch($user, $deviceId, $deviceName, $platform, $userAgent);

            if ($referralCode !== null && trim($referralCode) !== '') {
                app(ReferralService::class)->applyReferralOnSignup(
                    referee: $user,
                    rawCode: $referralCode,
                    deviceId: $deviceId,
                    userAgent: $userAgent,
                    awardImmediately: false,
                );
                $user->refresh();
            }

            return ['user' => $user, 'device' => $device];
        });

        app(EmailVerificationService::class)->sendWelcomeAndVerification($result['user']);

        return $result;
    }

    /**
     * Optional Google Socialite login/registration.
     *
     * @return array{user: User, device: Device}
     */
    public function loginOrRegisterWithGoogle(
        string $googleId,
        string $email,
        string $name,
        string $deviceId,
        ?string $deviceName = null,
        string $platform = 'web',
        ?string $userAgent = null,
    ): array {
        $normalizedEmail = mb_strtolower(trim($email));

        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $normalizedEmail)
            ->first();

        if ($user !== null && $user->isBlocked()) {
            throw new AccountBlockedException($user->status);
        }

        return DB::transaction(function () use ($user, $googleId, $normalizedEmail, $name, $deviceId, $deviceName, $platform, $userAgent): array {
            if ($user === null) {
                $user = User::query()->create([
                    'name' => trim($name) !== '' ? trim($name) : 'LearnVow Reader',
                    'email' => $normalizedEmail,
                    'email_verified_at' => now(),
                    'google_id' => $googleId,
                    'locale' => app()->getLocale(),
                    'country' => 'BD',
                    'plan' => 'free',
                    'status' => 'active',
                ]);
                $user->assignRole('reader');
            } else {
                $updates = [];
                if ($user->google_id !== $googleId) {
                    $updates['google_id'] = $googleId;
                }
                if ($user->email_verified_at === null) {
                    $updates['email_verified_at'] = now();
                }
                if ($updates !== []) {
                    $user->forceFill($updates)->save();
                }
                if ($user->roles()->count() === 0) {
                    $user->assignRole('reader');
                }
            }

            $device = $this->devices->registerOrTouch($user, $deviceId, $deviceName, $platform, $userAgent);

            return ['user' => $user, 'device' => $device];
        });
    }

    public function issueApiToken(User $user, Device $device): string
    {
        return $user->createToken('device:'.$device->device_id)->plainTextToken;
    }
}
