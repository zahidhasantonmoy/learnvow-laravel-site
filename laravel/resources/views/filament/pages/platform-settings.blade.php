<x-filament-panels::page>
    <div class="space-y-6">
        <form wire:submit="save" class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <div>
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Pricing, Author Share & Payment Settings (Super Admin Only)</h2>
                <p class="mt-1 text-sm text-gray-500">All money amounts are stored in integer paisa (100 paisa = ৳1). Every save writes a before/after entry to audit_logs.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label for="premium_monthly_poisha" class="block text-sm font-medium text-gray-700 dark:text-gray-200">LearnVow Premium Monthly Price (Paisa)</label>
                    <input id="premium_monthly_poisha" type="number" min="100" wire:model="premium_monthly_poisha" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">Default: 9900 paisa (৳99.00/month)</p>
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
                    <label for="min_payout_poisha" class="block text-sm font-medium text-gray-700 dark:text-gray-200">Minimum Author Payout (Paisa)</label>
                    <input id="min_payout_poisha" type="number" min="1000" wire:model="min_payout_poisha" class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                    <p class="mt-1 text-xs text-gray-500">Default: 50000 paisa (৳500.00)</p>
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
