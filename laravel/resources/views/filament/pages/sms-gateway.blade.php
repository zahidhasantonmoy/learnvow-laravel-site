@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
            <p class="text-sm text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.sms_gateway.subtitle') }}
            </p>
            <p class="mt-1 text-xs text-[#526071] dark:text-[#93A6B8]">
                {{ __('admin.sms_gateway.otp_redaction_note') }}
            </p>
        </div>

        @if (! $secretConfigured)
            <div class="rounded-[14px] border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-900 dark:border-red-800/70 dark:bg-red-950/40 dark:text-red-200">
                <strong>GATEWAY_DEVICE_SECRET:</strong> <code>.env</code> + <code>artisan config:cache</code>
            </div>
        @endif

        @if ($heartbeat['low_balance_warning'])
            <div class="rounded-[14px] border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-900 dark:border-amber-700/70 dark:bg-amber-950/40 dark:text-amber-200">
                <strong>{{ __('admin.sms_gateway.sim1') }} / {{ __('admin.sms_gateway.sim2') }}:</strong>
                &le; {{ BnNumeral::convert($heartbeat['low_balance_threshold']) }} SMS
            </div>
        @endif

        {{-- Live Gateway Health Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.sms_gateway.last_heartbeat') }}
                </p>
                <p class="mt-1.5 text-lg font-bold {{ $heartbeat['is_online'] ? 'text-[#0F766E] dark:text-[#56C2DE]' : 'text-red-600 dark:text-red-400' }}">
                    {{ $heartbeat['is_online'] ? '● '.__('admin.sms_gateway.status_online') : '● '.__('admin.sms_gateway.status_offline') }}
                </p>
                <p class="mt-1 text-xs text-[#526071] dark:text-[#93A6B8]">
                    {{ $heartbeat['device_name'] }} · {{ $heartbeat['last_heartbeat_human'] }}
                </p>
            </div>

            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.sms_gateway.battery') }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ $heartbeat['battery_pct'] !== null ? BnNumeral::convert($heartbeat['battery_pct']).'%' : '—' }}
                </p>
                <p class="mt-1 text-xs text-[#526071] dark:text-[#93A6B8]">
                    {{ $heartbeat['is_charging'] ? '⚡' : '🔋' }} {{ $secretConfigured ? __('admin.sms_gateway.hmac_valid') : 'HMAC —' }}
                </p>
            </div>

            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.sms_gateway.sim1') }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ $heartbeat['sim1_balance'] !== null ? BnNumeral::convert(number_format($heartbeat['sim1_balance'])).' SMS' : '—' }}
                </p>
                <p class="mt-1 text-xs text-[#526071] dark:text-[#93A6B8]">
                    {{ $heartbeat['sim1_enabled'] ? __('admin.common.active') : __('admin.common.inactive') }}
                </p>
            </div>

            <div class="rounded-[14px] border border-[#DCE4EC] bg-white p-5 dark:border-[#22303D] dark:bg-[#121B24]">
                <p class="text-xs font-semibold uppercase tracking-wide text-[#526071] dark:text-[#93A6B8]">
                    {{ __('admin.sms_gateway.sim2') }}
                </p>
                <p class="mt-1.5 text-xl font-bold text-[#111827] dark:text-[#ECF2F8]">
                    {{ $heartbeat['sim2_balance'] !== null ? BnNumeral::convert(number_format($heartbeat['sim2_balance'])).' SMS' : '—' }}
                </p>
                <p class="mt-1 text-xs text-[#526071] dark:text-[#93A6B8]">
                    {{ $heartbeat['sim2_enabled'] ? __('admin.common.active') : __('admin.common.inactive') }}
                </p>
            </div>
        </div>

        {{-- Remote Controls & Test SMS --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <form wire:submit="saveToggles" class="space-y-4 rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
                <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.nav.sms_gateway') }}
                </h2>

                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                    <input type="checkbox" wire:model="otp_enabled" class="h-4 w-4 rounded border-[#DCE4EC] text-[#0F5C73] focus:ring-[#0F5C73]">
                    <span>SMS OTP (60m TTL · 3m cooldown · 3/hr · 5/day)</span>
                </label>

                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                    <input type="checkbox" wire:model="mfs_enabled" class="h-4 w-4 rounded border-[#DCE4EC] text-[#0F5C73] focus:ring-[#0F5C73]">
                    <span>bKash / Nagad SMS Auto-Verification</span>
                </label>

                <div>
                    <x-filament::button type="submit" color="primary" class="min-h-[44px]">
                        {{ __('admin.common.save') }}
                    </x-filament::button>
                </div>
            </form>

            <form wire:submit="sendTestSms" class="space-y-4 rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
                <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                    {{ __('admin.sms_gateway.outbox_heading') }}
                </h2>
                <p class="text-xs text-[#526071] dark:text-[#93A6B8]">
                    URL: <code class="lv-mono">{{ $serverUrl }}</code>
                </p>

                <div>
                    <label for="test_phone" class="block text-sm font-medium text-[#111827] dark:text-[#ECF2F8]">
                        {{ __('admin.sms_gateway.col_recipient') }}
                    </label>
                    <input id="test_phone" type="text" wire:model="test_phone" placeholder="017XXXXXXXX" class="lv-mono mt-1.5 block min-h-[44px] w-full rounded-xl border border-[#DCE4EC] bg-[#EDF2F6]/60 px-3.5 py-2 text-sm text-[#111827] focus:border-[#0F5C73] focus:bg-white focus:outline-none dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#ECF2F8]" required>
                </div>

                <div>
                    <x-filament::button type="submit" color="info" class="min-h-[44px]">
                        OTP Test SMS
                    </x-filament::button>
                </div>
            </form>
        </div>

        {{-- Recent SMS Outbox --}}
        <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                {{ __('admin.sms_gateway.outbox_heading') }}
            </h2>
            @if ($outboxRows->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-[#DCE4EC] bg-[#F6F8FA] p-4 text-sm text-[#526071] dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#93A6B8]">
                    {{ __('admin.sms_gateway.empty_outbox') }}
                </p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead class="border-b border-[#DCE4EC] text-xs uppercase text-[#526071] dark:border-[#22303D] dark:text-[#93A6B8]">
                            <tr>
                                <th class="py-2.5 pr-4">#</th>
                                <th class="py-2.5 pr-4">{{ __('admin.sms_gateway.col_recipient') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.sms_gateway.col_priority') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.sms_gateway.col_status') }}</th>
                                <th class="py-2.5 pr-4">SIM</th>
                                <th class="py-2.5 pr-4">{{ __('admin.sms_gateway.col_error') }}</th>
                                <th class="py-2.5">{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCE4EC] dark:divide-[#22303D]">
                            @foreach ($outboxRows as $row)
                                <tr>
                                    <td class="lv-mono py-2.5 pr-4 text-xs">{{ $row->id }}</td>
                                    <td class="lv-mono py-2.5 pr-4 text-xs font-semibold">{{ $row->phone }}</td>
                                    <td class="py-2.5 pr-4 text-xs">{{ $row->purpose }}</td>
                                    <td class="py-2.5 pr-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase {{ in_array($row->status, ['sent', 'matched'], true) ? 'bg-[#E6F3F7] text-[#083344] dark:bg-[#103A48] dark:text-[#56C2DE]' : (in_array($row->status, ['failed', 'expired'], true) ? 'bg-red-100 text-red-800 dark:bg-red-950/60 dark:text-red-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300') }}">
                                            {{ strtoupper($row->status) }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 pr-4 text-xs">{{ $row->sim_slot ? 'SIM '.$row->sim_slot : '—' }}</td>
                                    <td class="max-w-[240px] py-2.5 pr-4 text-xs text-red-600 dark:text-red-400">{{ $row->error_message ?: '—' }}</td>
                                    <td class="py-2.5">
                                        @if (in_array($row->status, ['failed', 'expired'], true))
                                            <button type="button" wire:click="retrySms({{ $row->id }})" class="rounded-full bg-[#E6F3F7] px-3 py-1 text-xs font-semibold text-[#0F5C73] hover:bg-[#0F5C73] hover:text-white dark:bg-[#103A48] dark:text-[#56C2DE]">
                                                Retry
                                            </button>
                                        @else
                                            <span class="text-xs text-[#526071]">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Recent MFS SMS Logs --}}
        <section class="rounded-[14px] border border-[#DCE4EC] bg-white p-6 dark:border-[#22303D] dark:bg-[#121B24]">
            <h2 class="text-base font-semibold text-[#111827] dark:text-[#ECF2F8]">
                {{ __('admin.sms_gateway.mfs_heading') }}
            </h2>
            @if ($mfsRows->isEmpty())
                <p class="mt-3 rounded-xl border border-dashed border-[#DCE4EC] bg-[#F6F8FA] p-4 text-sm text-[#526071] dark:border-[#22303D] dark:bg-[#1A2633] dark:text-[#93A6B8]">
                    {{ __('admin.sms_gateway.empty_mfs') }}
                </p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[600px] text-left text-sm">
                        <thead class="border-b border-[#DCE4EC] text-xs uppercase text-[#526071] dark:border-[#22303D] dark:text-[#93A6B8]">
                            <tr>
                                <th class="py-2.5 pr-4">Provider</th>
                                <th class="py-2.5 pr-4">TrxID</th>
                                <th class="py-2.5 pr-4">{{ __('admin.payouts.amount') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.sms_gateway.col_recipient') }}</th>
                                <th class="py-2.5 pr-4">{{ __('admin.sms_gateway.col_status') }}</th>
                                <th class="py-2.5">{{ __('admin.audit.timestamp') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#DCE4EC] dark:divide-[#22303D]">
                            @foreach ($mfsRows as $mfs)
                                <tr>
                                    <td class="py-2.5 pr-4 text-xs font-bold uppercase">{{ $mfs->provider }}</td>
                                    <td class="lv-mono py-2.5 pr-4 text-xs font-semibold">{{ $mfs->trx_id }}</td>
                                    <td class="py-2.5 pr-4 font-semibold text-[#0F5C73] dark:text-[#56C2DE]">{{ BnNumeral::formatMoney((int) $mfs->amount_poisha) }}</td>
                                    <td class="lv-mono py-2.5 pr-4 text-xs">{{ $mfs->sender_number ?: '—' }}</td>
                                    <td class="py-2.5 pr-4">
                                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase {{ $mfs->status === 'matched' ? 'bg-[#E6F3F7] text-[#083344] dark:bg-[#103A48] dark:text-[#56C2DE]' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300' }}">
                                            {{ strtoupper($mfs->status) }}
                                        </span>
                                    </td>
                                    <td class="py-2.5 text-xs text-[#526071] dark:text-[#93A6B8]">{{ $mfs->received_at?->diffForHumans() ?? $mfs->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
