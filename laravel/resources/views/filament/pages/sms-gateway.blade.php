@php
    use App\Support\BnNumeral;
@endphp
<x-filament-panels::page>
    <div class="lv-page">
        <div class="lv-card lv-card--compact">
            <p class="lv-muted" style="margin-top:0;">{{ __('admin.sms_gateway.subtitle') }}</p>
            <p class="lv-xs">{{ __('admin.sms_gateway.otp_redaction_note') }}</p>
        </div>

        @if (! $secretConfigured)
            <div class="lv-banner lv-banner--danger">
                <strong>GATEWAY_DEVICE_SECRET:</strong> <code class="lv-mono">.env</code> + <code class="lv-mono">artisan config:cache</code>
            </div>
        @endif

        @if ($heartbeat['low_balance_warning'])
            <div class="lv-banner lv-banner--warn">
                <strong>{{ __('admin.sms_gateway.sim1') }} / {{ __('admin.sms_gateway.sim2') }}:</strong>
                &le; {{ BnNumeral::convert($heartbeat['low_balance_threshold']) }} SMS
            </div>
        @endif

        {{-- Live Gateway Health Cards --}}
        <div class="lv-grid-4">
            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.sms_gateway.last_heartbeat') }}</p>
                <p class="lv-kpi-val {{ $heartbeat['is_online'] ? 'lv-kpi-val--primary' : 'lv-kpi-val--danger' }}" style="font-size:1.1rem;">
                    {{ $heartbeat['is_online'] ? '● '.__('admin.sms_gateway.status_online') : '● '.__('admin.sms_gateway.status_offline') }}
                </p>
                <p class="lv-xs">{{ $heartbeat['device_name'] }} · {{ $heartbeat['last_heartbeat_human'] }}</p>
            </div>

            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.sms_gateway.battery') }}</p>
                <p class="lv-kpi-val">
                    {{ $heartbeat['battery_pct'] !== null ? BnNumeral::convert($heartbeat['battery_pct']).'%' : '—' }}
                </p>
                <p class="lv-xs">{{ $heartbeat['is_charging'] ? '⚡' : '🔋' }} {{ $secretConfigured ? __('admin.sms_gateway.hmac_valid') : 'HMAC —' }}</p>
            </div>

            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.sms_gateway.sim1') }}</p>
                <p class="lv-kpi-val">
                    {{ $heartbeat['sim1_balance'] !== null ? BnNumeral::convert(number_format($heartbeat['sim1_balance'])).' SMS' : '—' }}
                </p>
                <p class="lv-xs">{{ $heartbeat['sim1_enabled'] ? __('admin.common.active') : __('admin.common.inactive') }}</p>
            </div>

            <div class="lv-card lv-card--compact">
                <p class="lv-kpi-label">{{ __('admin.sms_gateway.sim2') }}</p>
                <p class="lv-kpi-val">
                    {{ $heartbeat['sim2_balance'] !== null ? BnNumeral::convert(number_format($heartbeat['sim2_balance'])).' SMS' : '—' }}
                </p>
                <p class="lv-xs">{{ $heartbeat['sim2_enabled'] ? __('admin.common.active') : __('admin.common.inactive') }}</p>
            </div>
        </div>

        {{-- Remote Controls & Test SMS --}}
        <div class="lv-grid-2">
            <form wire:submit="saveToggles" class="lv-card">
                <h2 class="lv-h2">{{ __('admin.nav.sms_gateway') }}</h2>
                <div style="margin-top:0.75rem;">
                    <label class="lv-check">
                        <input type="checkbox" wire:model="otp_enabled">
                        <span>SMS OTP (60m TTL · 3m cooldown · 3/hr · 5/day)</span>
                    </label>
                    <label class="lv-check">
                        <input type="checkbox" wire:model="mfs_enabled">
                        <span>bKash / Nagad SMS Auto-Verification</span>
                    </label>
                </div>
                <div style="margin-top:1rem;">
                    <x-filament::button type="submit" color="primary">{{ __('admin.common.save') }}</x-filament::button>
                </div>
            </form>

            <form wire:submit="sendTestSms" class="lv-card">
                <h2 class="lv-h2">{{ __('admin.sms_gateway.outbox_heading') }}</h2>
                <p class="lv-xs">URL: <code class="lv-mono">{{ $serverUrl }}</code></p>

                <div style="margin-top:0.875rem;">
                    <label for="test_phone" class="lv-label">{{ __('admin.sms_gateway.col_recipient') }}</label>
                    <input id="test_phone" type="text" wire:model="test_phone" placeholder="017XXXXXXXX" class="lv-input lv-mono" required>
                </div>

                <div style="margin-top:1rem;">
                    <x-filament::button type="submit" color="info">OTP Test SMS</x-filament::button>
                </div>
            </form>
        </div>

        {{-- Recent SMS Outbox --}}
        <section class="lv-card">
            <h2 class="lv-h2">{{ __('admin.sms_gateway.outbox_heading') }}</h2>
            @if ($outboxRows->isEmpty())
                <p class="lv-empty">{{ __('admin.sms_gateway.empty_outbox') }}</p>
            @else
                <div class="lv-table-wrap">
                    <table class="lv-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('admin.sms_gateway.col_recipient') }}</th>
                                <th>{{ __('admin.sms_gateway.col_priority') }}</th>
                                <th>{{ __('admin.sms_gateway.col_status') }}</th>
                                <th>SIM</th>
                                <th>{{ __('admin.sms_gateway.col_error') }}</th>
                                <th>{{ __('admin.common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($outboxRows as $row)
                                <tr>
                                    <td class="lv-mono" style="font-size:0.75rem;">{{ $row->id }}</td>
                                    <td class="lv-mono" style="font-size:0.75rem;font-weight:600;">{{ $row->phone }}</td>
                                    <td style="font-size:0.75rem;">{{ $row->purpose }}</td>
                                    <td>
                                        <span class="lv-pill {{ in_array($row->status, ['sent', 'matched'], true) ? 'lv-pill--teal' : (in_array($row->status, ['failed', 'expired'], true) ? 'lv-pill--danger' : 'lv-pill--warn') }}">
                                            {{ strtoupper($row->status) }}
                                        </span>
                                    </td>
                                    <td style="font-size:0.75rem;">{{ $row->sim_slot ? 'SIM '.$row->sim_slot : '—' }}</td>
                                    <td style="font-size:0.75rem;color:#DC2626;max-width:240px;">{{ $row->error_message ?: '—' }}</td>
                                    <td>
                                        @if (in_array($row->status, ['failed', 'expired'], true))
                                            <button type="button" wire:click="retrySms({{ $row->id }})" class="lv-pill lv-pill--teal" style="border:0;cursor:pointer;">Retry</button>
                                        @else
                                            <span class="lv-xs" style="margin:0;">—</span>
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
        <section class="lv-card">
            <h2 class="lv-h2">{{ __('admin.sms_gateway.mfs_heading') }}</h2>
            @if ($mfsRows->isEmpty())
                <p class="lv-empty">{{ __('admin.sms_gateway.empty_mfs') }}</p>
            @else
                <div class="lv-table-wrap">
                    <table class="lv-table">
                        <thead>
                            <tr>
                                <th>Provider</th>
                                <th>TrxID</th>
                                <th>{{ __('admin.payouts.amount') }}</th>
                                <th>{{ __('admin.sms_gateway.col_recipient') }}</th>
                                <th>{{ __('admin.sms_gateway.col_status') }}</th>
                                <th>{{ __('admin.audit.timestamp') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mfsRows as $mfs)
                                <tr>
                                    <td style="font-size:0.75rem;font-weight:700;text-transform:uppercase;">{{ $mfs->provider }}</td>
                                    <td class="lv-mono" style="font-size:0.75rem;font-weight:600;">{{ $mfs->trx_id }}</td>
                                    <td class="lv-accent">{{ BnNumeral::formatMoney((int) $mfs->amount_poisha) }}</td>
                                    <td class="lv-mono" style="font-size:0.75rem;">{{ $mfs->sender_number ?: '—' }}</td>
                                    <td>
                                        <span class="lv-pill {{ $mfs->status === 'matched' ? 'lv-pill--teal' : 'lv-pill--warn' }}">
                                            {{ strtoupper($mfs->status) }}
                                        </span>
                                    </td>
                                    <td class="lv-xs" style="margin:0;">{{ $mfs->received_at?->diffForHumans() ?? $mfs->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-filament-panels::page>
