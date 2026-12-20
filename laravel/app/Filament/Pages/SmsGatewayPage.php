<?php

namespace App\Filament\Pages;

use App\Models\MfsSmsLog;
use App\Models\PlatformSetting;
use App\Models\SmsOutbox;
use App\Services\AdminOperationsService;
use App\Services\SmsGatewayService;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use Throwable;
use UnitEnum;

class SmsGatewayPage extends Page
{
    protected static ?string $slug = 'sms-gateway';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.sms-gateway';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.sms_gateway');
    }

    public function getTitle(): string
    {
        return __('admin.sms_gateway.title');
    }

    public bool $otp_enabled = true;

    public bool $mfs_enabled = true;

    public string $test_phone = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $info = app(SmsGatewayService::class)->heartbeatInfo();
        $this->otp_enabled = (bool) $info['otp_enabled'];
        $this->mfs_enabled = (bool) $info['mfs_enabled'];
    }

    public function saveToggles(): void
    {
        abort_unless(static::canAccess(), 403);

        $updates = [
            'gateway_otp_enabled' => $this->otp_enabled ? '1' : '0',
            'gateway_mfs_enabled' => $this->mfs_enabled ? '1' : '0',
        ];

        $before = PlatformSetting::query()->whereIn('key', array_keys($updates))->pluck('value', 'key')->all();

        foreach ($updates as $key => $val) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $val, 'group' => 'gateway', 'updated_by' => auth()->id()]
            );
        }

        app(AdminOperationsService::class)->recordAudit(
            action: 'gateway.toggles_updated',
            subject: null,
            actor: auth()->user(),
            before: $before,
            after: $updates,
            ip: request()->ip(),
            userAgent: request()->userAgent(),
        );

        Notification::make()
            ->title(__('admin.sms_gateway.controls_saved_toast'))
            ->success()
            ->send();
    }

    public function sendTestSms(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->validate([
            'test_phone' => ['required', 'string', 'max:32'],
        ]);

        try {
            $normalized = PhoneNormalizer::normalize($this->test_phone);
        } catch (Throwable) {
            Notification::make()->title(__('admin.sms_gateway.invalid_phone_toast'))->danger()->send();

            return;
        }

        $code = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        app(SmsGatewayService::class)->queueOtpSms($normalized, $code, 'admin_test', 'en');

        $this->test_phone = '';

        Notification::make()
            ->title(__('admin.sms_gateway.test_queued_toast', ['phone' => $normalized]))
            ->success()
            ->send();
    }

    public function retrySms(int $smsId): void
    {
        abort_unless(static::canAccess(), 403);

        $sms = SmsOutbox::query()->find($smsId);
        if ($sms !== null && in_array($sms->status, ['failed', 'expired'], true)) {
            $sms->forceFill([
                'status' => 'pending',
                'attempts' => 0,
                'claimed_at' => null,
                'error_message' => null,
                'expires_at' => now()->addMinutes(60),
            ])->save();

            Notification::make()->title(__('admin.sms_gateway.retry_queued_toast', ['id' => $sms->id]))->success()->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'heartbeat' => app(SmsGatewayService::class)->heartbeatInfo(),
            'secretConfigured' => trim((string) config('learnvow.gateway.secret', '')) !== '',
            'serverUrl' => rtrim((string) config('app.url'), '/'),
            'outboxRows' => SmsOutbox::query()->latest('id')->limit(20)->get(),
            'mfsRows' => MfsSmsLog::query()->with('matchedPayment.order')->latest('id')->limit(20)->get(),
        ];
    }
}
