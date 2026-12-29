<?php

namespace App\Filament\Pages;

use App\Models\PlatformSetting;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

class MaintenanceModePage extends Page
{
    protected static ?string $slug = 'maintenance';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.maintenance-mode';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.maintenance_mode');
    }

    public function getTitle(): string
    {
        return __('admin.maintenance.title');
    }

    public string $bypass_secret = '';

    public string $maintenance_message = 'LearnVow is undergoing scheduled maintenance. Please check back in a few minutes.';

    public string $maintenance_message_bn = 'LearnVow-এ নির্ধারিত রক্ষণাবেক্ষণ কাজ চলছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $stored = PlatformSetting::query()
            ->whereIn('key', ['maintenance_bypass_secret', 'maintenance_message_en', 'maintenance_message_bn'])
            ->pluck('value', 'key')
            ->all();

        $storedSecret = $stored['maintenance_bypass_secret'] ?? null;
        $this->bypass_secret = is_string($storedSecret) && strlen($storedSecret) >= 16
            ? $storedSecret
            : 'lv-bypass-'.Str::random(20);

        if (! empty($stored['maintenance_message_en'])) {
            $this->maintenance_message = (string) $stored['maintenance_message_en'];
        }
        if (! empty($stored['maintenance_message_bn'])) {
            $this->maintenance_message_bn = (string) $stored['maintenance_message_bn'];
        }
    }

    public function enableMaintenance(): void
    {
        abort_unless(static::canAccess(), 403);

        $secret = trim($this->bypass_secret);
        if (strlen($secret) < 12) {
            $secret = 'lv-bypass-'.Str::random(20);
            $this->bypass_secret = $secret;
        }

        $msgEn = trim($this->maintenance_message) !== ''
            ? mb_substr(trim($this->maintenance_message), 0, 500)
            : 'LearnVow is undergoing scheduled maintenance. Please check back in a few minutes.';
        $msgBn = trim($this->maintenance_message_bn) !== ''
            ? mb_substr(trim($this->maintenance_message_bn), 0, 500)
            : 'LearnVow-এ নির্ধারিত রক্ষণাবেক্ষণ কাজ চলছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।';

        $this->maintenance_message = $msgEn;
        $this->maintenance_message_bn = $msgBn;

        $settingsToPersist = [
            'maintenance_bypass_secret' => $secret,
            'maintenance_message_en' => $msgEn,
            'maintenance_message_bn' => $msgBn,
            'android_maintenance_mode' => '1',
        ];
        foreach ($settingsToPersist as $key => $value) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'operations', 'updated_by' => auth()->id()]
            );
        }

        Artisan::call('down', [
            '--secret' => $secret,
            '--retry' => 60,
            '--refresh' => 60,
        ]);

        // Auto-attach the maintenance bypass cookie so the owner does not lock themselves out.
        Cookie::queue(MaintenanceModeBypassCookie::create($secret));

        app(AdminOperationsService::class)->recordAudit(
            action: 'maintenance.enabled',
            subject: null,
            actor: auth()->user(),
            before: ['maintenance' => false],
            after: [
                'maintenance' => true,
                'bypass_configured' => true,
                'message_en' => $msgEn,
                'message_bn' => $msgBn,
            ],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title(__('admin.maintenance.enabled_toast'))
            ->warning()
            ->send();
    }

    public function disableMaintenance(): void
    {
        abort_unless(static::canAccess(), 403);

        Artisan::call('up');

        PlatformSetting::query()->updateOrCreate(
            ['key' => 'android_maintenance_mode'],
            ['value' => '0', 'group' => 'operations', 'updated_by' => auth()->id()]
        );

        app(AdminOperationsService::class)->recordAudit(
            action: 'maintenance.disabled',
            subject: null,
            actor: auth()->user(),
            before: ['maintenance' => true],
            after: ['maintenance' => false],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title(__('admin.maintenance.disabled_toast'))
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'isDown' => app()->isDownForMaintenance(),
            'bypassUrl' => url('/'.$this->bypass_secret),
        ];
    }
}
