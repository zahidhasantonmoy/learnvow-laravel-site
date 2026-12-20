@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="lv-page lv-page--760">
        <div class="lv-grid-3">
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('print_partner.profile.active_queue') }}</p>
                <p class="lv-kpi-val">{{ BnNumeral::convert(number_format($activeCount)) }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('print_partner.profile.completed_deliveries') }}</p>
                <p class="lv-kpi-val lv-kpi-val--primary">{{ BnNumeral::convert(number_format($completedCount)) }}</p>
            </div>
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('print_partner.profile.settlement_total') }}</p>
                <p class="lv-kpi-val">{{ BnNumeral::formatMoney((int) $totalSettlementPoisha) }}</p>
            </div>
        </div>

        <form wire:submit="save" class="lv-card">
            <div class="lv-row-between">
                <div>
                    <h2 class="lv-h2">{{ __('print_partner.profile.account_info') }}</h2>
                    <p class="lv-muted">
                        {{ __('print_partner.profile.signed_in_as') }} <strong class="lv-mono">{{ $email }}</strong>
                    </p>
                </div>
                <span class="lv-pill lv-pill--teal">{{ __('print_partner.badge') }}</span>
            </div>

            <div class="lv-grid-2" style="margin-top:1.25rem;">
                <div>
                    <label for="partner_name" class="lv-label">{{ __('print_partner.profile.partner_name') }}</label>
                    <input id="partner_name" type="text" wire:model="name" required class="lv-input">
                    @error('name')
                        <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="partner_email" class="lv-label">{{ __('print_partner.profile.account_email') }}</label>
                    <input id="partner_email" type="email" value="{{ $email }}" disabled class="lv-input lv-mono" style="opacity:0.7;">
                </div>
                <div>
                    <label for="partner_phone" class="lv-label">{{ __('print_partner.profile.contact_phone') }}</label>
                    <input id="partner_phone" type="tel" wire:model="phone" class="lv-input lv-mono">
                    @error('phone')
                        <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="partner_locale" class="lv-label">{{ __('print_partner.profile.preferred_language') }}</label>
                    <select id="partner_locale" wire:model="locale" class="lv-select">
                        <option value="en">English (EN)</option>
                        <option value="bn">বাংলা (BN)</option>
                    </select>
                    @error('locale')
                        <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="lv-divider lv-row-between">
                <span class="lv-xs" style="margin:0;">{{ __('admin.common.audit_notice') }}</span>
                <x-filament::button type="submit" color="primary" style="min-height:44px;">
                    {{ __('print_partner.profile.save_btn') }}
                </x-filament::button>
            </div>
        </form>

        <form wire:submit="updatePassword" class="lv-card">
            <input type="email" name="username" autocomplete="username" value="{{ $email }}" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;" tabindex="-1" aria-hidden="true" readonly>
            <h2 class="lv-h2">{{ __('print_partner.profile.password_heading') }}</h2>
            <p class="lv-muted">{{ __('print_partner.profile.password_desc') }}</p>

            <div class="lv-grid-2" style="margin-top:1.25rem;">
                <div class="lv-span-2">
                    <label for="current_password" class="lv-label">{{ __('print_partner.profile.current_password') }}</label>
                    <input id="current_password" type="password" wire:model="current_password" autocomplete="current-password" required class="lv-input">
                    @error('current_password')
                        <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="new_password" class="lv-label">{{ __('print_partner.profile.new_password') }}</label>
                    <input id="new_password" type="password" wire:model="new_password" autocomplete="new-password" required class="lv-input">
                    @error('new_password')
                        <p class="lv-xs" style="color:var(--lv-danger-text);">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="new_password_confirmation" class="lv-label">{{ __('print_partner.profile.confirm_password') }}</label>
                    <input id="new_password_confirmation" type="password" wire:model="new_password_confirmation" autocomplete="new-password" required class="lv-input">
                </div>
            </div>

            <div class="lv-divider" style="display:flex;justify-content:flex-end;">
                <x-filament::button type="submit" color="primary" style="min-height:44px;">
                    {{ __('print_partner.profile.update_password_btn') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
