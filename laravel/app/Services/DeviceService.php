<?php

namespace App\Services;

use App\Exceptions\DeviceLimitExceededException;
use App\Models\AuditLog;
use App\Models\Device;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class DeviceService
{
    public function maxActiveDevices(): int
    {
        return max(1, min(20, (int) (app(AdminOperationsService::class)->currentSettings()['drm_max_active_devices'] ?? Device::MAX_ACTIVE_DEVICES)));
    }

    /**
     * Enforce the configured device limit on paid chapter streaming and offline downloads.
     * - Rejects explicitly revoked devices immediately (Super Admin or user revocation).
     * - Rejects an extra device (or missing device fingerprint once the active limit is reached).
     */
    public function enforceForContentAccess(
        User $user,
        ?string $deviceId,
        ?string $deviceName = null,
        string $platform = 'web',
        ?string $userAgent = null,
    ): ?Device {
        $cleanId = $deviceId !== null ? trim($deviceId) : '';
        $maxDevices = $this->maxActiveDevices();

        return DB::transaction(function () use ($user, $cleanId, $deviceName, $platform, $userAgent, $maxDevices): ?Device {
            $activeCount = Device::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->count();

            if ($cleanId === '') {
                if ($activeCount >= $maxDevices) {
                    throw new DeviceLimitExceededException(__('drm.errors.device_limit_exceeded'));
                }

                return null;
            }

            $existing = Device::query()
                ->where('user_id', $user->id)
                ->where('device_id', $cleanId)
                ->first();

            if ($existing !== null) {
                if ($existing->revoked_at !== null) {
                    throw new AuthorizationException(__('drm.errors.device_revoked'));
                }

                $existing->update([
                    'device_name' => $deviceName ?: $existing->device_name,
                    'platform' => $platform ?: $existing->platform,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : $existing->user_agent,
                    'last_seen_at' => now(),
                ]);

                return $existing;
            }

            if ($activeCount >= $maxDevices) {
                throw new DeviceLimitExceededException(__('drm.errors.device_limit_exceeded'));
            }

            return Device::query()->create([
                'user_id' => $user->id,
                'device_id' => $cleanId,
                'device_name' => $deviceName ?: ucfirst($platform).' Reader',
                'platform' => $platform ?: 'web',
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'last_seen_at' => now(),
            ]);
        });
    }

    /**
     * Register or touch a device fingerprint for a user, enforcing max 3 active devices.
     */
    public function registerOrTouch(
        User $user,
        string $deviceId,
        ?string $deviceName = null,
        string $platform = 'web',
        ?string $userAgent = null,
    ): Device {
        $deviceId = trim($deviceId);

        return DB::transaction(function () use ($user, $deviceId, $deviceName, $platform, $userAgent): Device {
            $existing = Device::query()
                ->where('user_id', $user->id)
                ->where('device_id', $deviceId)
                ->first();

            if ($existing !== null && $existing->revoked_at === null) {
                $existing->update([
                    'device_name' => $deviceName ?: $existing->device_name,
                    'platform' => $platform,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : $existing->user_agent,
                    'last_seen_at' => now(),
                ]);

                return $existing;
            }

            $activeCount = Device::query()
                ->where('user_id', $user->id)
                ->whereNull('revoked_at')
                ->count();

            $maxDevices = $this->maxActiveDevices();
            if ($activeCount >= $maxDevices) {
                throw new DeviceLimitExceededException();
            }

            if ($existing !== null) {
                $existing->update([
                    'device_name' => $deviceName ?: $existing->device_name,
                    'platform' => $platform,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : $existing->user_agent,
                    'last_seen_at' => now(),
                    'revoked_at' => null,
                ]);

                return $existing;
            }

            return Device::query()->create([
                'user_id' => $user->id,
                'device_id' => $deviceId,
                'device_name' => $deviceName ?: ucfirst($platform).' Device',
                'platform' => $platform,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'last_seen_at' => now(),
            ]);
        });
    }

    public function updateFcmToken(User $user, string $deviceId, string $fcmToken): Device
    {
        $device = Device::query()
            ->where('user_id', $user->id)
            ->where('device_id', trim($deviceId))
            ->whereNull('revoked_at')
            ->first();

        if ($device === null) {
            throw (new \Illuminate\Database\Eloquent\ModelNotFoundException)->setModel(Device::class);
        }

        $device->update([
            'fcm_token' => trim($fcmToken),
            'fcm_token_updated_at' => now(),
        ]);

        return $device->fresh();
    }

    public function revoke(Device $device, User $actor, ?string $ip = null, ?string $userAgent = null): Device
    {
        return DB::transaction(function () use ($device, $actor, $ip, $userAgent): Device {
            $before = ['revoked_at' => $device->revoked_at?->toIso8601String()];

            $device->update(['revoked_at' => now()]);

            // Revoke any Sanctum Bearer tokens bound to this device fingerprint.
            $device->user->tokens()
                ->where('name', 'device:'.$device->device_id)
                ->delete();

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'device.revoked',
                'subject_type' => Device::class,
                'subject_id' => $device->id,
                'before' => $before,
                'after' => [
                    'user_id' => $device->user_id,
                    'device_id' => $device->device_id,
                    'revoked_at' => $device->revoked_at?->toIso8601String(),
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'created_at' => now(),
            ]);

            return $device->fresh();
        });
    }
}
