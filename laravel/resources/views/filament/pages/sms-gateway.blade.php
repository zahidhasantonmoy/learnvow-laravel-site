<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Warning banners --}}
        @if (! $secretConfigured)
            <div class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900 dark:border-red-700 dark:bg-red-950/40 dark:text-red-200">
                <strong>GATEWAY_DEVICE_SECRET not set:</strong> Add <code>GATEWAY_DEVICE_SECRET</code> to your server <code>.env</code> and run <code>artisan config:cache</code> before pairing your Android gateway phone.
            </div>
        @endif

        @if ($heartbeat['low_balance_warning'])
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
                <strong>Low SIM SMS Balance Warning:</strong> One of your active SIMs has {{ $heartbeat['low_balance_threshold'] }} or fewer SMS remaining. Top up your SIM bundle and update balance in the Android Gateway app.
            </div>
        @endif

        {{-- Live Gateway Health Cards --}}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Gateway Phone Status</p>
                <p class="mt-1 text-xl font-bold {{ $heartbeat['is_online'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                    {{ $heartbeat['is_online'] ? 'ONLINE' : 'OFFLINE' }}
                </p>
                <p class="text-xs text-gray-500 mt-1">{{ $heartbeat['device_name'] }} · {{ $heartbeat['last_heartbeat_human'] }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">Battery</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">
                    {{ $heartbeat['battery_pct'] !== null ? $heartbeat['battery_pct'].'%' : '—' }}
                </p>
                <p class="text-xs text-gray-500 mt-1">{{ $heartbeat['is_charging'] ? 'Charging' : 'On battery' }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">SIM 1 SMS Balance</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">
                    {{ $heartbeat['sim1_balance'] !== null ? number_format($heartbeat['sim1_balance']).' SMS' : '—' }}
                </p>
                <p class="text-xs text-gray-500 mt-1">{{ $heartbeat['sim1_enabled'] ? 'Enabled' : 'Disabled' }}</p>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <p class="text-xs font-semibold uppercase text-gray-500">SIM 2 SMS Balance</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">
                    {{ $heartbeat['sim2_balance'] !== null ? number_format($heartbeat['sim2_balance']).' SMS' : '—' }}
                </p>
                <p class="text-xs text-gray-500 mt-1">{{ $heartbeat['sim2_enabled'] ? 'Enabled' : 'Disabled' }}</p>
            </div>
        </div>

        {{-- Remote Controls & Test SMS --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <form wire:submit="saveToggles" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-4">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Remote Kill-Switches</h2>
                <p class="text-xs text-gray-500">Changes sync automatically to your Android Gateway phone on the next poll/heartbeat.</p>

                <label class="flex items-center gap-3 text-sm font-medium text-gray-800 dark:text-gray-200 cursor-pointer">
                    <input type="checkbox" wire:model="otp_enabled" class="rounded border-gray-300">
                    <span>Enable SMS OTP Sending (60m TTL, 3m resend cooldown, 3/hr, 5/day)</span>
                </label>

                <label class="flex items-center gap-3 text-sm font-medium text-gray-800 dark:text-gray-200 cursor-pointer">
                    <input type="checkbox" wire:model="mfs_enabled" class="rounded border-gray-300">
                    <span>Enable bKash / Nagad SMS Auto-Verification</span>
                </label>

                <div class="pt-2">
                    <x-filament::button type="submit" color="primary">Save Remote Controls</x-filament::button>
                </div>
            </form>

            <form wire:submit="sendTestSms" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-4">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Queue Test OTP SMS</h2>
                <p class="text-xs text-gray-500">Server URL for Android app: <code>{{ $serverUrl }}</code> · Secret: <strong>{{ $secretConfigured ? 'Configured ✓' : 'Not Set' }}</strong></p>

                <div>
                    <label for="test_phone" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Bangladeshi Mobile Number</label>
                    <input id="test_phone" type="text" wire:model="test_phone" placeholder="017XXXXXXXX" class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-800" required>
                </div>

                <x-filament::button type="submit" color="warning">Queue Test SMS</x-filament::button>
            </form>
        </div>

        {{-- Recent SMS Outbox --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Recent SMS Outbox (Last 20)</h2>
            @if ($outboxRows->isEmpty())
                <p class="text-sm text-gray-500">No SMS queued yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                            <tr>
                                <th class="py-2 pr-3">#</th>
                                <th class="py-2 pr-3">Phone</th>
                                <th class="py-2 pr-3">Purpose</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2 pr-3">SIM</th>
                                <th class="py-2 pr-3">When</th>
                                <th class="py-2">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($outboxRows as $row)
                                <tr>
                                    <td class="py-2 pr-3 font-mono">{{ $row->id }}</td>
                                    <td class="py-2 pr-3 font-mono">{{ $row->phone }}</td>
                                    <td class="py-2 pr-3">{{ $row->purpose }}</td>
                                    <td class="py-2 pr-3 font-semibold">{{ strtoupper($row->status) }}</td>
                                    <td class="py-2 pr-3">{{ $row->sim_slot ? 'SIM '.$row->sim_slot : '—' }}</td>
                                    <td class="py-2 pr-3 text-xs text-gray-500">{{ $row->created_at?->diffForHumans() }}</td>
                                    <td class="py-2">
                                        @if (in_array($row->status, ['failed', 'expired'], true))
                                            <button type="button" wire:click="retrySms({{ $row->id }})" class="text-xs font-semibold text-emerald-700 hover:underline cursor-pointer">Retry</button>
                                        @else
                                            <span class="text-xs text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Recent MFS SMS Logs (bKash / Nagad) --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900 space-y-3">
            <h2 class="text-base font-semibold text-gray-900 dark:text-white">Recent bKash / Nagad SMS Logs (Last 20)</h2>
            @if ($mfsRows->isEmpty())
                <p class="text-sm text-gray-500">No MFS SMS received from the gateway phone yet.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-gray-800">
                            <tr>
                                <th class="py-2 pr-3">Provider</th>
                                <th class="py-2 pr-3">TrxID</th>
                                <th class="py-2 pr-3">Amount</th>
                                <th class="py-2 pr-3">Sender</th>
                                <th class="py-2 pr-3">Status</th>
                                <th class="py-2">Received</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                            @foreach ($mfsRows as $mfs)
                                <tr>
                                    <td class="py-2 pr-3 uppercase font-semibold">{{ $mfs->provider }}</td>
                                    <td class="py-2 pr-3 font-mono font-semibold">{{ $mfs->trx_id }}</td>
                                    <td class="py-2 pr-3">৳{{ number_format($mfs->amount_poisha / 100, 2) }}</td>
                                    <td class="py-2 pr-3 font-mono">{{ $mfs->sender_number ?: '—' }}</td>
                                    <td class="py-2 pr-3 font-semibold uppercase">{{ $mfs->status }}</td>
                                    <td class="py-2 text-xs text-gray-500">{{ $mfs->received_at?->diffForHumans() ?? $mfs->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
