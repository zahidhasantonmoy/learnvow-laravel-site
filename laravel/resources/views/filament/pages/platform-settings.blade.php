@php
    use App\Support\BnNumeral;

    $isPlaceholderMerchant = str_contains($bkash_number, '01700-000000') || str_contains($nagad_number, '01700-000000');
    $premiumPreview = BnNumeral::formatMoney(max(0, (int) $premium_monthly_poisha));
    $minPayoutPreview = BnNumeral::formatMoney(max(0, (int) $min_payout_poisha));
    $feePctPreview = BnNumeral::convert(number_format(max(0, (int) $manual_fee_bps) / 100, 2));
@endphp
<x-filament-panels::page>
    <div class="lv-page lv-page--960">
        <div class="lv-card lv-card--compact">
            <p class="lv-muted" style="margin-top:0;">{{ __('admin.settings.subtitle') }}</p>
            <p class="lv-xs">{{ __('admin.common.poisha_note') }} {{ __('admin.common.audit_notice') }}</p>
        </div>

        @if ($isPlaceholderMerchant)
            <div class="lv-banner lv-banner--warn">
                <strong>{{ __('admin.settings.prelaunch_title') }}</strong>
                {{ __('admin.settings.prelaunch_body') }}
            </div>
        @endif

        <form wire:submit="save" class="lv-page">
            {{-- Card 1: Manual Payment Accounts --}}
            <section class="lv-card">
                <h2 class="lv-h2">{{ __('admin.settings.section_accounts') }}</h2>
                <p class="lv-muted">{{ __('admin.settings.section_accounts_desc') }}</p>

                <div class="lv-grid-2" style="margin-top: 1.25rem;">
                    <div>
                        <label for="bkash_number" class="lv-label">{{ __('admin.settings.bkash_number') }}</label>
                        <input id="bkash_number" type="text" wire:model="bkash_number" class="lv-input lv-mono" required>
                    </div>
                    <div>
                        <label for="nagad_number" class="lv-label">{{ __('admin.settings.nagad_number') }}</label>
                        <input id="nagad_number" type="text" wire:model="nagad_number" class="lv-input lv-mono" required>
                    </div>
                </div>
            </section>

            {{-- Card 2: Pricing, Fees & Policy Windows --}}
            <section class="lv-card">
                <h2 class="lv-h2">{{ __('admin.settings.section_pricing') }}</h2>
                <p class="lv-muted">{{ __('admin.settings.section_pricing_desc') }}</p>

                <div class="lv-grid-2" style="margin-top: 1.25rem;">
                    <div>
                        <label for="premium_monthly_poisha" class="lv-label">{{ __('admin.settings.premium_monthly_poisha') }}</label>
                        <input id="premium_monthly_poisha" type="number" min="100" wire:model.live="premium_monthly_poisha" class="lv-input lv-mono" required>
                        <p class="lv-xs">
                            {{ __('admin.settings.premium_monthly_help') }} ·
                            <span class="lv-accent">{{ __('admin.settings.live_preview') }} {{ $premiumPreview }}</span>
                        </p>
                    </div>

                    <div>
                        <label for="manual_fee_bps" class="lv-label">{{ __('admin.settings.manual_fee_bps') }}</label>
                        <input id="manual_fee_bps" type="number" min="0" max="5000" wire:model.live="manual_fee_bps" class="lv-input lv-mono" required>
                        <p class="lv-xs">
                            {{ __('admin.settings.manual_fee_help') }} ·
                            <span class="lv-accent">{{ __('admin.settings.live_preview') }} {{ $feePctPreview }}%</span>
                        </p>
                    </div>

                    <div>
                        <label for="trial_days" class="lv-label">{{ __('admin.settings.trial_days') }}</label>
                        <input id="trial_days" type="number" min="0" max="90" wire:model="trial_days" class="lv-input lv-mono" required>
                    </div>

                    <div>
                        <label for="grace_days" class="lv-label">{{ __('admin.settings.grace_days') }}</label>
                        <input id="grace_days" type="number" min="0" max="30" wire:model="grace_days" class="lv-input lv-mono" required>
                    </div>

                    <div class="lv-span-2">
                        <label for="refund_window_days" class="lv-label">{{ __('admin.settings.refund_window_days') }}</label>
                        <input id="refund_window_days" type="number" min="0" max="90" wire:model="refund_window_days" class="lv-input lv-mono" required>
                        <p class="lv-xs">{{ __('admin.settings.refund_window_help') }}</p>
                    </div>
                </div>
            </section>

            {{-- Card 3: Author Economics & Sample Limits --}}
            <section class="lv-card">
                <h2 class="lv-h2">{{ __('admin.settings.section_economics') }}</h2>
                <p class="lv-muted">{{ __('admin.settings.section_economics_desc') }}</p>

                <div class="lv-grid-3" style="margin-top: 1.25rem;">
                    <div>
                        <label for="default_author_share_pct" class="lv-label">{{ __('admin.settings.default_author_share_pct') }}</label>
                        <input id="default_author_share_pct" type="number" min="1" max="100" wire:model="default_author_share_pct" class="lv-input lv-mono" required>
                        <p class="lv-xs">{{ __('admin.settings.default_author_share_help') }}</p>
                    </div>

                    <div>
                        <label for="min_payout_poisha" class="lv-label">{{ __('admin.settings.min_payout_poisha') }}</label>
                        <input id="min_payout_poisha" type="number" min="1000" wire:model.live="min_payout_poisha" class="lv-input lv-mono" required>
                        <p class="lv-xs">
                            {{ __('admin.settings.min_payout_help') }} ·
                            <span class="lv-accent">{{ __('admin.settings.live_preview') }} {{ $minPayoutPreview }}</span>
                        </p>
                    </div>

                    <div>
                        <label for="max_sample_percent" class="lv-label">{{ __('admin.settings.max_sample_percent') }}</label>
                        <input id="max_sample_percent" type="number" min="5" max="100" wire:model="max_sample_percent" class="lv-input lv-mono" required>
                        <p class="lv-xs">{{ __('admin.settings.max_sample_help') }}</p>
                    </div>
                </div>
            </section>

            {{-- Card 4: International Payments & Currency --}}
            <section class="lv-card">
                <h2 class="lv-h2">{{ __('admin.settings.section_international') }}</h2>
                <p class="lv-muted">{{ __('admin.settings.section_international_desc') }}</p>

                <div class="lv-grid-3" style="margin-top: 1.25rem;">
                    <div>
                        <label for="default_currency" class="lv-label">{{ __('admin.settings.default_currency') }}</label>
                        <select id="default_currency" wire:model="default_currency" class="lv-select">
                            <option value="BDT">BDT (৳)</option>
                            <option value="USD">USD ($)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="EUR">EUR (€)</option>
                        </select>
                    </div>

                    <div>
                        <label for="supported_countries" class="lv-label">{{ __('admin.settings.enabled_countries') }}</label>
                        <input id="supported_countries" type="text" wire:model="supported_countries" placeholder="BD,GB,US,CA" class="lv-input lv-mono" style="text-transform:uppercase;" required>
                    </div>

                    <div style="display:flex;align-items:flex-end;">
                        <label class="lv-check">
                            <input type="checkbox" wire:model="international_payments_enabled">
                            <span>{{ __('admin.settings.international_driver') }}</span>
                        </label>
                    </div>
                </div>
            </section>

            {{-- Sticky Save Bar --}}
            <div class="lv-sticky-bar">
                <span class="lv-xs" style="margin:0;">{{ __('admin.common.audit_notice') }}</span>
                <x-filament::button type="submit" color="primary">
                    {{ __('admin.settings.save_btn') }}
                </x-filament::button>
            </div>
        </form>

        {{-- Finance Exports Card --}}
        <section class="lv-card">
            <h2 class="lv-h2">{{ __('admin.analytics.export_orders') }} &amp; {{ __('admin.analytics.export_payouts') }}</h2>
            <p class="lv-muted">{{ __('admin.common.audit_notice') }}</p>

            <div class="lv-flex-wrap" style="margin-top: 1rem;">
                <a href="{{ route('admin.exports.orders') }}" class="lv-btn-pill lv-btn-pill--primary">
                    {{ __('admin.analytics.export_orders') }}
                </a>
                <a href="{{ route('admin.exports.payouts') }}" class="lv-btn-pill lv-btn-pill--secondary">
                    {{ __('admin.analytics.export_payouts') }}
                </a>
            </div>
        </section>
    </div>
</x-filament-panels::page>
