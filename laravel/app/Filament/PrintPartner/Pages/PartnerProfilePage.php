<?php

namespace App\Filament\PrintPartner\Pages;

use App\Models\AuditLog;
use App\Models\PrintOrder;
use App\Models\User;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PartnerProfilePage extends Page
{
    protected static ?string $slug = 'profile';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-circle';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.print-partner.profile';

    public static function getNavigationLabel(): string
    {
        return __('print_partner.profile_nav');
    }

    public function getTitle(): string
    {
        return __('print_partner.profile_title');
    }

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $locale = 'en';

    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public int $completedCount = 0;

    public int $activeCount = 0;

    public int $totalSettlementPoisha = 0;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! $user->isBlocked() && $user->hasRole('print-partner');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        /** @var User $user */
        $user = auth()->user();
        $this->name = (string) $user->name;
        $this->email = (string) ($user->email ?? '');
        $this->phone = (string) ($user->phone ?? '');
        $this->locale = (string) ($user->locale ?? 'en');

        $this->completedCount = PrintOrder::query()
            ->where('assigned_partner_id', $user->id)
            ->where('type', 'bd_pod')
            ->where('status', 'delivered')
            ->count();

        $this->activeCount = PrintOrder::query()
            ->where('assigned_partner_id', $user->id)
            ->where('type', 'bd_pod')
            ->whereIn('status', ['received', 'printing', 'ready', 'shipped'])
            ->count();

        $this->totalSettlementPoisha = (int) PrintOrder::query()
            ->where('assigned_partner_id', $user->id)
            ->where('type', 'bd_pod')
            ->where('status', 'delivered')
            ->sum('partner_cost_poisha');
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        /** @var User $user */
        $user = auth()->user();

        if (trim($this->phone) !== '') {
            try {
                $this->phone = PhoneNormalizer::normalize($this->phone);
            } catch (ValidationException $e) {
                $this->addError('phone', $e->validator->errors()->first('phone') ?: __('auth.invalid_phone'));

                return;
            }
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32', Rule::unique('users', 'phone')->ignore($user->id)],
            'locale' => ['required', 'in:en,bn'],
        ]);

        $before = ['name' => $user->name, 'phone' => $user->phone, 'locale' => $user->locale];

        $user->forceFill([
            'name' => trim($validated['name']),
            'phone' => ! empty($validated['phone']) ? trim((string) $validated['phone']) : $user->phone,
            'locale' => $validated['locale'],
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'print_partner.profile_updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => $before,
            'after' => ['name' => $user->name, 'phone' => $user->phone, 'locale' => $user->locale],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        Notification::make()
            ->title(__('print_partner.profile.saved_toast'))
            ->success()
            ->send();
    }

    public function updatePassword(): void
    {
        abort_unless(static::canAccess(), 403);

        $validated = $this->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ]);

        /** @var User $user */
        $user = auth()->user();

        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            $this->addError('current_password', __('print_partner.profile.password_mismatch'));

            return;
        }

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'print_partner.password_updated',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'before' => ['password_changed' => false],
            'after' => ['password_changed' => true],
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $this->current_password = '';
        $this->new_password = '';
        $this->new_password_confirmation = '';

        Notification::make()
            ->title(__('print_partner.profile.password_updated_toast'))
            ->success()
            ->send();
    }
}
