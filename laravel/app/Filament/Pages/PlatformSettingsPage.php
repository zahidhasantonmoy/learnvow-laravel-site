<?php

namespace App\Filament\Pages;

use App\Services\AdminOperationsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class PlatformSettingsPage extends Page
{
    protected static ?string $slug = 'settings';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.platform-settings';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.platform_settings');
    }

    public function getTitle(): string
    {
        return __('admin.settings.title');
    }

    public int $premium_monthly_poisha = 9900;

    public int $default_author_share_pct = 80;

    public int $manual_fee_bps = 0;

    public int $trial_days = 7;

    public int $grace_days = 3;

    public int $refund_window_days = 7;

    public int $min_payout_poisha = 50000;

    public string $bkash_number = '';

    public string $nagad_number = '';

    public string $default_currency = 'BDT';

    public string $supported_countries = 'BD';

    public bool $international_payments_enabled = false;

    public int $max_sample_percent = 50;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $settings = app(AdminOperationsService::class)->currentSettings();

        $this->premium_monthly_poisha = (int) $settings['premium_monthly_poisha'];
        $this->default_author_share_pct = (int) $settings['default_author_share_pct'];
        $this->manual_fee_bps = (int) $settings['manual_fee_bps'];
        $this->trial_days = (int) $settings['trial_days'];
        $this->grace_days = (int) $settings['grace_days'];
        $this->refund_window_days = (int) $settings['refund_window_days'];
        $this->min_payout_poisha = (int) $settings['min_payout_poisha'];
        $this->bkash_number = (string) $settings['bkash_number'];
        $this->nagad_number = (string) $settings['nagad_number'];
        $this->default_currency = (string) $settings['default_currency'];
        $this->supported_countries = (string) $settings['supported_countries'];
        $this->international_payments_enabled = (bool) $settings['international_payments_enabled'];
        $this->max_sample_percent = (int) $settings['max_sample_percent'];
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        app(AdminOperationsService::class)->updateSettings(
            actor: auth()->user(),
            input: [
                'premium_monthly_poisha' => $this->premium_monthly_poisha,
                'default_author_share_pct' => $this->default_author_share_pct,
                'manual_fee_bps' => $this->manual_fee_bps,
                'trial_days' => $this->trial_days,
                'grace_days' => $this->grace_days,
                'refund_window_days' => $this->refund_window_days,
                'min_payout_poisha' => $this->min_payout_poisha,
                'bkash_number' => $this->bkash_number,
                'nagad_number' => $this->nagad_number,
                'default_currency' => $this->default_currency,
                'supported_countries' => $this->supported_countries,
                'international_payments_enabled' => $this->international_payments_enabled ? 1 : 0,
                'max_sample_percent' => $this->max_sample_percent,
            ],
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title(__('admin.settings.saved_toast'))
            ->body(__('admin.settings.saved_body'))
            ->success()
            ->send();
    }
}
