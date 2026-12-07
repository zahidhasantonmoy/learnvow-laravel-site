<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">{{ __('print_partner.profile.active_queue') }}</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($activeCount) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">{{ __('print_partner.profile.completed_deliveries') }}</p>
                <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($completedCount) }}</p>
            </div>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">{{ __('print_partner.profile.settlement_total') }}</p>
                <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">৳{{ number_format($totalSettlementPoisha / 100, 2) }}</p>
            </div>
        </div>

        <form wire:submit="save" class="space-y-4 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">{{ __('print_partner.profile.account_info') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ __('print_partner.profile.signed_in_as') }} <strong>{{ $email }}</strong></p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="partner_name" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('print_partner.profile.partner_name') }}</label>
                    <input id="partner_name" type="text" wire:model="name" required class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                </div>
                <div>
                    <label for="partner_email" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('print_partner.profile.account_email') }}</label>
                    <input id="partner_email" type="email" value="{{ $email }}" disabled class="mt-1 block w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800">
                </div>
                <div>
                    <label for="partner_phone" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('print_partner.profile.contact_phone') }}</label>
                    <input id="partner_phone" type="tel" wire:model="phone" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                </div>
                <div>
                    <label for="partner_locale" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('print_partner.profile.preferred_language') }}</label>
                    <select id="partner_locale" wire:model="locale" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                        <option value="en">English (EN)</option>
                        <option value="bn">বাংলা (BN)</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end">
                <x-filament::button type="submit" color="primary">
                    {{ __('print_partner.profile.save_btn') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
