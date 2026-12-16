<?php

namespace App\Filament\Pages;

use App\Models\Device;
use App\Models\PlatformSetting;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class ContentProtectionPage extends Page
{
    protected static ?string $slug = 'protection';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.content-protection';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.content_protection');
    }

    public function getTitle(): string
    {
        return __('admin.protection.title');
    }

    public int $max_active_devices = 3;

    public int $signed_url_ttl_minutes = 15;

    public bool $social_drm_watermark_enabled = true;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $stored = PlatformSetting::query()->whereIn('key', [
            'drm_max_active_devices',
            'drm_signed_url_ttl_minutes',
            'drm_social_watermark_enabled',
        ])->pluck('value', 'key');

        $this->max_active_devices = (int) ($stored['drm_max_active_devices'] ?? Device::MAX_ACTIVE_DEVICES);
        $this->signed_url_ttl_minutes = (int) ($stored['drm_signed_url_ttl_minutes'] ?? 15);
        $this->social_drm_watermark_enabled = (bool) ($stored['drm_social_watermark_enabled'] ?? true);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'max_active_devices' => ['required', 'integer', 'min:1', 'max:10'],
            'signed_url_ttl_minutes' => ['required', 'integer', 'min:5', 'max:60'],
            'social_drm_watermark_enabled' => ['boolean'],
        ]);

        $updates = [
            'drm_max_active_devices' => (string) $this->max_active_devices,
            'drm_signed_url_ttl_minutes' => (string) $this->signed_url_ttl_minutes,
            'drm_social_watermark_enabled' => $this->social_drm_watermark_enabled ? '1' : '0',
        ];

        $before = PlatformSetting::query()->whereIn('key', array_keys($updates))->pluck('value', 'key')->all();

        foreach ($updates as $key => $val) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $val, 'group' => 'protection', 'updated_by' => auth()->id()]
            );
        }

        app(AdminOperationsService::class)->recordAudit(
            action: 'protection.updated',
            subject: null,
            actor: auth()->user(),
            before: $before,
            after: $updates,
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title('Content protection policy updated and audited.')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'activeDevicesCount' => Device::query()->whereNull('revoked_at')->count(),
            'revokedDevicesCount' => Device::query()->whereNotNull('revoked_at')->count(),
        ];
    }
}
