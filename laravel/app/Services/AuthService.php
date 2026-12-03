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
    public const OTP_RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly DeviceService $devices,
    ) {}

    public function requestOtp(string $rawPhone, ?string $ipAddress = null): OtpCode
    {
        $phone = PhoneNormalizer::normalize($rawPhone);

        $existingUser = User::query()->where('phone', $phone)->first();
        if ($existingUser !== null && $existingUser->isBlocked()) {
            throw new AccountBlockedException($existingUser->status);
        }

        $recentOtp = OtpCode::query()
            ->where('phone', $phone)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($recentOtp !== null && $recentOtp->created_at !== null) {
            $elapsed = (int) $recentOtp->created_at->diffInSeconds(now());
            if ($elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
                throw new OtpCooldownException(max(1, self::OTP_RESEND_COOLDOWN_SECONDS - $elapsed));
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = DB::transaction(function () use ($phone, $code, $ipAddress): OtpCode {
            OtpCode::query()
                ->where('phone', $phone)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            return OtpCode::query()->create([
                'phone' => $phone,
                'code_hash' => Hash::make($code),
                'purpose' => 'auth',
                'attempts' => 0,
                'expires_at' => now()->addMinutes(OtpCode::TTL_MINUTES),
                'ip_address' => $ipAddress,
            ]);
        });

        SendOtpJob::dispatch($phone, $code, 'auth');

        return $otp;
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
