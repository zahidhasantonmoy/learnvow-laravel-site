<?php

namespace App\Filament\Pages;

use App\Models\PlatformSetting;
use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Safe Maintenance Mode toggle (SUPER-006).
 * Always enforces a bypass secret token so Super Admin can never lock themselves out.
 */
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

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $storedSecret = PlatformSetting::query()->where('key', 'maintenance_bypass_secret')->value('value');
        $this->bypass_secret = is_string($storedSecret) && strlen($storedSecret) >= 16
            ? $storedSecret
            : 'lv-bypass-'.Str::random(20);
    }

    public function enableMaintenance(): void
    {
        abort_unless(static::canAccess(), 403);

        $secret = trim($this->bypass_secret);
        if (strlen($secret) < 12) {
            $secret = 'lv-bypass-'.Str::random(20);
            $this->bypass_secret = $secret;
        }

        PlatformSetting::query()->updateOrCreate(
            ['key' => 'maintenance_bypass_secret'],
            ['value' => $secret, 'group' => 'operations', 'updated_by' => auth()->id()]
        );

        Artisan::call('down', [
            '--secret' => $secret,
            '--retry' => 60,
        ]);

        app(AdminOperationsService::class)->recordAudit(
            action: 'maintenance.enabled',
            subject: null,
            actor: auth()->user(),
            before: ['maintenance' => false],
            after: ['maintenance' => true, 'bypass_configured' => true],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title('Maintenance mode enabled with bypass link.')
            ->warning()
            ->send();
    }

    public function disableMaintenance(): void
    {
        abort_unless(static::canAccess(), 403);

        Artisan::call('up');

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
            ->title('Maintenance mode disabled. Site is live.')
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
