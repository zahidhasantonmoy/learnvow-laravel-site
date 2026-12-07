<x-filament-panels::page>
    <div class="space-y-6">
        @if (str_contains($bkash_number, '01700-000000') || str_contains($nagad_number, '01700-000000'))
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
                <strong>Pre-launch checklist:</strong> bKash/Nagad Send Money numbers are still set to placeholder test values (<code>01700-000000</code>). Replace them with your real merchant numbers below before accepting live customer payments.
            </div>
        @endif

        <form wire:submit="save" class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Pricing, Author Share & Payment Settings (Super Admin Only)</h2>
                <p class="mt-1 text-sm text-gray-500">All money amounts are stored in integer poisha (100 poisha = ৳1). Every save writes a before/after entry to audit_logs.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="premium_monthly_poisha" class="block text-sm font-medium text-gray-700 dark:text-gray-200">LearnVow Premium Monthly Price (Poisha)</label>
                    <input id="premium_monthly_poisha" type="number" min="100" wire:model="premium_monthly_poisha" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">Default: 9900 poisha (৳99.00/month)</p>
                </div>

                <div>
                    <label for="default_author_share_pct" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Default Author Revenue Share (%)</label>
                    <input id="default_author_share_pct" type="number" min="1" max="100" wire:model="default_author_share_pct" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">Default: 80% of net revenue</p>
                </div>

                <div>
                    <label for="manual_fee_bps" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Manual Payment Fee (Basis Points)</label>
                    <input id="manual_fee_bps" type="number" min="0" max="5000" wire:model="manual_fee_bps" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">100 bps = 1.00%</p>
                </div>

                <div>
                    <label for="min_payout_poisha" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Minimum Author Payout (Poisha)</label>
                    <input id="min_payout_poisha" type="number" min="1000" wire:model="min_payout_poisha" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">Default: 50000 poisha (৳500.00)</p>
                </div>

                <div>
                    <label for="trial_days" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Premium Free Trial Days</label>
                    <input id="trial_days" type="number" min="0" max="90" wire:model="trial_days" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                </div>

                <div>
                    <label for="grace_days" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Subscription Grace Period Days</label>
                    <input id="grace_days" type="number" min="0" max="30" wire:model="grace_days" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                </div>

                <div>
                    <label for="refund_window_days" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Refund Policy Window (Days)</label>
                    <input id="refund_window_days" type="number" min="0" max="90" wire:model="refund_window_days" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">Default: 7 days (Admins enforce window; Super Admin may override with audit log)</p>
                </div>

                <div>
                    <label for="bkash_number" class="block text-sm font-medium text-gray-700 dark:text-gray-200">bKash Send Money Number</label>
                    <input id="bkash_number" type="text" wire:model="bkash_number" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                </div>

                <div>
                    <label for="nagad_number" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Nagad Send Money Number</label>
                    <input id="nagad_number" type="text" wire:model="nagad_number" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                </div>

                <div>
                    <label for="max_sample_percent" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Max Author Free Sample % (5–100)</label>
                    <input id="max_sample_percent" type="number" min="5" max="100" wire:model="max_sample_percent" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">Maximum % of a paid book authors may offer as a free sample.</p>
                </div>
            </div>

            <div class="border-t border-gray-200 pt-5 dark:border-gray-800">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white">International Payments, Currency & Country Availability</h3>
                <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="default_currency" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Default Currency</label>
                        <select id="default_currency" wire:model="default_currency" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800">
                            <option value="BDT">BDT (৳)</option>
                            <option value="USD">USD ($)</option>
                            <option value="GBP">GBP (£)</option>
                            <option value="EUR">EUR (€)</option>
                        </select>
                    </div>
                    <div>
                        <label for="supported_countries" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Country Availability (ISO codes)</label>
                        <input id="supported_countries" type="text" wire:model="supported_countries" placeholder="BD,GB,US,CA" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm uppercase dark:border-gray-700 dark:bg-gray-800" required>
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-200 cursor-pointer">
                            <input type="checkbox" wire:model="international_payments_enabled" class="rounded border-gray-300">
                            <span>Enable International Payments (Phase 2)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end">
                <x-filament::button type="submit" color="primary">
                    Save Platform Settings
                </x-filament::button>
            </div>
        </form>

        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Finance Exports (Excel / .xlsx — Super Admin Only)</h2>
            <p class="mt-1 text-sm text-gray-500">Download full accounting ledgers in Excel format. Every export is logged in audit_logs.</p>

            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('admin.exports.orders') }}" class="inline-flex items-center rounded-lg bg-emerald-700 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-800">
                    Export Orders Ledger (.xlsx)
                </a>
                <a href="{{ route('admin.exports.payouts') }}" class="inline-flex items-center rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700">
                    Export Author Payouts (.xlsx)
                </a>
            </div>
        </div>
    </div>
</x-filament-panels::page>
