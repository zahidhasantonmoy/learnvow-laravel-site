@php
    use App\Support\BnNumeral;

    $isPlaceholderMerchant = str_contains($bkash_number, '01700-000000') || str_contains($nagad_number, '01700-000000');
    $premiumPreview = BnNumeral::formatMoney(max(0, (int) $premium_monthly_poisha));
    $minPayoutPreview = BnNumeral::formatMoney(max(0, (int) $min_payout_poisha));
    $feePctPreview = BnNumeral::convert(number_format(max(0, (int) $manual_fee_bps) / 100, 2));
@endphp
<x-filament-panels::page>
    <div class="mx-auto max-w-[960px] space-y-6">
        <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
            <p class="text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.settings.subtitle') }}
            </p>
            <p class="mt-1 text-xs text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.common.poisha_note') }} {{ __('admin.common.audit_notice') }}
            </p>
        </div>

        @if ($isPlaceholderMerchant)
            <div class="rounded-[14px] border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/40 dark:text-amber-200">
                <strong>{{ __('admin.settings.prelaunch_title') }}</strong>
                {{ __('admin.settings.prelaunch_body') }}
            </div>
        @endif

        <form wire:submit="save" class="space-y-6">
            {{-- Card 1: Manual Payment Accounts --}}
            <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
                <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.settings.section_accounts') }}
                </h2>
                <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.settings.section_accounts_desc') }}
                </p>

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="bkash_number" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.bkash_number') }}
                        </label>
                        <input id="bkash_number" type="text" wire:model="bkash_number" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                    </div>

                    <div>
                        <label for="nagad_number" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.nagad_number') }}
                        </label>
                        <input id="nagad_number" type="text" wire:model="nagad_number" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                    </div>
                </div>
            </section>

            {{-- Card 2: Pricing, Fees & Policy Windows --}}
            <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
                <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.settings.section_pricing') }}
                </h2>
                <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.settings.section_pricing_desc') }}
                </p>

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="premium_monthly_poisha" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.premium_monthly_poisha') }}
                        </label>
                        <input id="premium_monthly_poisha" type="number" min="100" wire:model.live="premium_monthly_poisha" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                        <p class="mt-1.5 text-xs text-[#526071] dark:text-[#93A6B8]">
                            {{ __('admin.settings.premium_monthly_help') }} ·
                            <span class="font-semibold text-[#0F5C73] dark:text-[#56C2DE]">{{ __('admin.settings.live_preview') }} {{ $premiumPreview }}</span>
                        </p>
                    </div>

                    <div>
                        <label for="manual_fee_bps" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.manual_fee_bps') }}
                        </label>
                        <input id="manual_fee_bps" type="number" min="0" max="5000" wire:model.live="manual_fee_bps" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                        <p class="mt-1.5 text-xs text-[#526071] dark:text-[#93A6B8]">
                            {{ __('admin.settings.manual_fee_help') }} ·
                            <span class="font-semibold text-[#0F5C73] dark:text-[#56C2DE]">{{ __('admin.settings.live_preview') }} {{ $feePctPreview }}%</span>
                        </p>
                    </div>

                    <div>
                        <label for="trial_days" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.trial_days') }}
                        </label>
                        <input id="trial_days" type="number" min="0" max="90" wire:model="trial_days" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                    </div>

                    <div>
                        <label for="grace_days" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.grace_days') }}
                        </label>
                        <input id="grace_days" type="number" min="0" max="30" wire:model="grace_days" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                    </div>

                    <div class="md:col-span-2">
                        <label for="refund_window_days" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.refund_window_days') }}
                        </label>
                        <input id="refund_window_days" type="number" min="0" max="90" wire:model="refund_window_days" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                        <p class="mt-1.5 text-xs text-[#526071] dark:text-[#93A6B8]">
                            {{ __('admin.settings.refund_window_help') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Card 3: Author Economics & Sample Limits --}}
            <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
                <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.settings.section_economics') }}
                </h2>
                <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.settings.section_economics_desc') }}
                </p>

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="default_author_share_pct" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.default_author_share_pct') }}
                        </label>
                        <input id="default_author_share_pct" type="number" min="1" max="100" wire:model="default_author_share_pct" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                        <p class="mt-1.5 text-xs text-[#526071] dark:text-[#93A6B8]">
                            {{ __('admin.settings.default_author_share_help') }}
                        </p>
                    </div>

                    <div>
                        <label for="min_payout_poisha" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.min_payout_poisha') }}
                        </label>
                        <input id="min_payout_poisha" type="number" min="1000" wire:model.live="min_payout_poisha" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                        <p class="mt-1.5 text-xs text-[#526071] dark:text-[#93A6B8]">
                            {{ __('admin.settings.min_payout_help') }} ·
                            <span class="font-semibold text-[#0F5C73] dark:text-[#56C2DE]">{{ __('admin.settings.live_preview') }} {{ $minPayoutPreview }}</span>
                        </p>
                    </div>

                    <div>
                        <label for="max_sample_percent" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.max_sample_percent') }}
                        </label>
                        <input id="max_sample_percent" type="number" min="5" max="100" wire:model="max_sample_percent" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                        <p class="mt-1.5 text-xs text-[#526071] dark:text-[#93A6B8]">
                            {{ __('admin.settings.max_sample_help') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Card 4: International Payments & Currency --}}
            <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
                <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.settings.section_international') }}
                </h2>
                <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.settings.section_international_desc') }}
                </p>

                <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="default_currency" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.default_currency') }}
                        </label>
                        <select id="default_currency" wire:model="default_currency" class="mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]">
                            <option value="BDT">BDT (৳)</option>
                            <option value="USD">USD ($)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="EUR">EUR (€)</option>
                        </select>
                    </div>

                    <div>
                        <label for="supported_countries" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            {{ __('admin.settings.enabled_countries') }}
                        </label>
                        <input id="supported_countries" type="text" wire:model="supported_countries" placeholder="BD,GB,US,CA" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm uppercase text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                    </div>

                    <div class="flex items-end pb-2">
                        <label class="inline-flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                            <input type="checkbox" wire:model="international_payments_enabled" class="h-4 w-4 rounded border-[#DCE4EC] text-[#0F5C73] focus:ring-[#0F5C73]">
                            <span>{{ __('admin.settings.international_driver') }}</span>
                        </label>
                    </div>
                </div>
            </section>

            {{-- Sticky Save Bar --}}
            <div class="sticky bottom-3 z-10 flex flex-wrap items-center justify-between gap-3 rounded-[14px] border border-[#DCE4EC] bg-white/95 px-5 py-3.5 shadow-sm backdrop-blur dark:border-[#22303D] dark:bg-[#121B24]/95">
                <span class="text-xs text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.common.audit_notice') }}
                </span>
                <x-filament::button type="submit" color="primary" class="min-h-[44px]">
                    {{ __('admin.settings.save_btn') }}
                </x-filament::button>
            </div>
        </form>

        {{-- Finance Exports Card --}}
        <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                {{ __('admin.analytics.export_orders') }} &amp; {{ __('admin.analytics.export_payouts') }}
            </h2>
            <p class="mt-1 text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.common.audit_notice') }}
            </p>

            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('admin.exports.orders') }}" class="inline-flex min-h-[44px] items-center rounded-full bg-[#0F5C73] px-5 py-2 text-sm font-medium text-white transition hover:bg-[#0B4759] dark:bg-[#56C2DE] dark:text-[#06242E]">
                    {{ __('admin.analytics.export_orders') }}
                </a>
                <a href="{{ route('admin.exports.payouts') }}" class="inline-flex min-h-[44px] items-center rounded-full border border-[#5B6AD0] bg-[#EEF0FC] px-5 py-2 text-sm font-medium text-[#2A347A] transition hover:bg-[#5B6AD0] hover:text-white dark:border-[#9AA6F8] dark:bg-[#222959] dark:text-[#9AA6F8]">
                    {{ __('admin.analytics.export_payouts') }}
                </a>
            </div>
        </section>
    </div>
</x-filament-panels::page>
