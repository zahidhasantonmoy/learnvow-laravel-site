<x-filament-panels::page>
    <style>
        .lv-gw-wrap { display: flex; flex-direction: column; gap: 20px; }
        .lv-gw-alert { padding: 14px 18px; border-radius: 12px; font-size: 13px; line-height: 1.5; border: 1px solid; }
        .lv-gw-alert-danger { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .lv-gw-alert-warn { background: #fffbeb; border-color: #fde68a; color: #92400e; }
        .lv-gw-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
        .lv-gw-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        @media (max-width: 1024px) { .lv-gw-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .lv-gw-grid-2 { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .lv-gw-grid-4 { grid-template-columns: 1fr; } }
        .lv-gw-card { background: #ffffff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); }
        .dark .lv-gw-card { background: #18181b; border-color: #27272a; }
        .lv-gw-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #6b7280; margin: 0; }
        .lv-gw-val { font-size: 22px; font-weight: 800; margin: 6px 0 4px; color: #111827; }
        .dark .lv-gw-val { color: #f9fafb; }
        .lv-gw-val-online { color: #059669 !important; }
        .lv-gw-val-offline { color: #dc2626 !important; }
        .lv-gw-sub { font-size: 12px; color: #6b7280; margin: 0; }
        .lv-gw-h2 { font-size: 16px; font-weight: 700; margin: 0 0 6px; color: #111827; }
        .dark .lv-gw-h2 { color: #f9fafb; }
        .lv-gw-check { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500; margin: 12px 0; cursor: pointer; }
        .lv-gw-input { width: 100%; border: 1px solid #d1d5db; border-radius: 9px; padding: 9px 12px; font-size: 14px; margin-top: 6px; background: #fff; color: #111827; }
        .dark .lv-gw-input { background: #27272a; border-color: #3f3f46; color: #f9fafb; }
        .lv-gw-table-wrap { overflow-x: auto; margin-top: 10px; }
        .lv-gw-table { width: 100%; border-collapse: collapse; font-size: 13px; text-align: left; }
        .lv-gw-table th { font-size: 11px; font-weight: 700; text-transform: uppercase; color: #6b7280; padding: 10px 12px; border-bottom: 1px solid #e5e7eb; white-space: nowrap; }
        .lv-gw-table td { padding: 10px 12px; border-bottom: 1px solid #f3f4f6; vertical-align: middle; }
        .dark .lv-gw-table th, .dark .lv-gw-table td { border-color: #27272a; }
        .lv-gw-pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .lv-gw-pill-sent, .lv-gw-pill-matched { background: #dcfce7; color: #166534; }
        .lv-gw-pill-failed, .lv-gw-pill-expired { background: #fee2e2; color: #991b1b; }
        .lv-gw-pill-pending, .lv-gw-pill-processing, .lv-gw-pill-unmatched { background: #fef3c7; color: #92400e; }
        .lv-gw-retry { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; border-radius: 7px; padding: 4px 10px; font-size: 12px; font-weight: 700; cursor: pointer; }
        .lv-gw-retry:hover { background: #d1fae5; }
        .lv-gw-err { font-size: 12px; color: #b91c1c; max-width: 280px; }
    </style>

    <div class="lv-gw-wrap">
        {{-- Warning banners --}}
        @if (! $secretConfigured)
            <div class="lv-gw-alert lv-gw-alert-danger">
                <strong>GATEWAY_DEVICE_SECRET not set:</strong> Add <code>GATEWAY_DEVICE_SECRET</code> to your server <code>.env</code> and run <code>artisan config:cache</code> before pairing your Android gateway phone.
            </div>
        @endif

        @if ($heartbeat['low_balance_warning'])
            <div class="lv-gw-alert lv-gw-alert-warn">
                <strong>Low SIM SMS Balance Warning:</strong> One of your active SIMs has {{ $heartbeat['low_balance_threshold'] }} or fewer SMS remaining. Top up your SIM bundle and update balance in the Android Gateway app.
            </div>
        @endif

        {{-- Live Gateway Health Cards --}}
        <div class="lv-gw-grid-4">
            <div class="lv-gw-card">
                <p class="lv-gw-label">Gateway Phone Status</p>
                <p class="lv-gw-val {{ $heartbeat['is_online'] ? 'lv-gw-val-online' : 'lv-gw-val-offline' }}">
                    {{ $heartbeat['is_online'] ? '● ONLINE' : '● OFFLINE' }}
                </p>
                <p class="lv-gw-sub">{{ $heartbeat['device_name'] }} · {{ $heartbeat['last_heartbeat_human'] }}</p>
            </div>

            <div class="lv-gw-card">
                <p class="lv-gw-label">Battery</p>
                <p class="lv-gw-val">
                    {{ $heartbeat['battery_pct'] !== null ? $heartbeat['battery_pct'].'%' : '—' }}
                </p>
                <p class="lv-gw-sub">{{ $heartbeat['is_charging'] ? 'Charging' : 'On battery' }}</p>
            </div>

            <div class="lv-gw-card">
                <p class="lv-gw-label">SIM 1 SMS Balance</p>
                <p class="lv-gw-val">
                    {{ $heartbeat['sim1_balance'] !== null ? number_format($heartbeat['sim1_balance']).' SMS' : '—' }}
                </p>
                <p class="lv-gw-sub">{{ $heartbeat['sim1_enabled'] ? 'Enabled ✓' : 'Disabled' }}</p>
            </div>

            <div class="lv-gw-card">
                <p class="lv-gw-label">SIM 2 SMS Balance</p>
                <p class="lv-gw-val">
                    {{ $heartbeat['sim2_balance'] !== null ? number_format($heartbeat['sim2_balance']).' SMS' : '—' }}
                </p>
                <p class="lv-gw-sub">{{ $heartbeat['sim2_enabled'] ? 'Enabled ✓' : 'Disabled' }}</p>
            </div>
        </div>

        {{-- Remote Controls & Test SMS --}}
        <div class="lv-gw-grid-2">
            <form wire:submit="saveToggles" class="lv-gw-card">
                <h2 class="lv-gw-h2">Remote Kill-Switches</h2>
                <p class="lv-gw-sub">Changes sync automatically to your Android Gateway phone on the next poll/heartbeat.</p>

                <label class="lv-gw-check">
                    <input type="checkbox" wire:model="otp_enabled">
                    <span>Enable SMS OTP Sending (60m TTL, 3m resend cooldown, 3/hr, 5/day)</span>
                </label>

                <label class="lv-gw-check">
                    <input type="checkbox" wire:model="mfs_enabled">
                    <span>Enable bKash / Nagad SMS Auto-Verification</span>
                </label>

                <div style="margin-top: 16px;">
                    <x-filament::button type="submit" color="primary">Save Remote Controls</x-filament::button>
                </div>
            </form>

            <form wire:submit="sendTestSms" class="lv-gw-card">
                <h2 class="lv-gw-h2">Queue Test OTP SMS</h2>
                <p class="lv-gw-sub">Server URL: <code>{{ $serverUrl }}</code> · Secret: <strong>{{ $secretConfigured ? 'Configured ✓' : 'Not Set' }}</strong></p>

                <div style="margin-top: 14px;">
                    <label for="test_phone" style="font-size: 12px; font-weight: 600;">Bangladeshi Mobile Number</label>
                    <input id="test_phone" type="text" wire:model="test_phone" placeholder="017XXXXXXXX" class="lv-gw-input" required>
                </div>

                <div style="margin-top: 14px;">
                    <x-filament::button type="submit" color="warning">Queue Test SMS</x-filament::button>
                </div>
            </form>
        </div>

        {{-- Recent SMS Outbox --}}
        <div class="lv-gw-card">
            <h2 class="lv-gw-h2">Recent SMS Outbox (Last 20)</h2>
            @if ($outboxRows->isEmpty())
                <p class="lv-gw-sub">No SMS queued yet.</p>
            @else
                <div class="lv-gw-table-wrap">
                    <table class="lv-gw-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Phone</th>
                                <th>Purpose</th>
                                <th>Status</th>
                                <th>SIM</th>
                                <th>Error / Detail</th>
                                <th>When</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($outboxRows as $row)
                                <tr>
                                    <td style="font-family: monospace;">{{ $row->id }}</td>
                                    <td style="font-family: monospace; font-weight: 600;">{{ $row->phone }}</td>
                                    <td>{{ $row->purpose }}</td>
                                    <td>
                                        <span class="lv-gw-pill lv-gw-pill-{{ $row->status }}">{{ strtoupper($row->status) }}</span>
                                    </td>
                                    <td>{{ $row->sim_slot ? 'SIM '.$row->sim_slot : '—' }}</td>
                                    <td class="lv-gw-err">{{ $row->error_message ?: '—' }}</td>
                                    <td class="lv-gw-sub">{{ $row->created_at?->diffForHumans() }}</td>
                                    <td>
                                        @if (in_array($row->status, ['failed', 'expired'], true))
                                            <button type="button" wire:click="retrySms({{ $row->id }})" class="lv-gw-retry">Retry</button>
                                        @else
                                            <span class="lv-gw-sub">—</span>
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
        <div class="lv-gw-card">
            <h2 class="lv-gw-h2">Recent bKash / Nagad SMS Logs (Last 20)</h2>
            @if ($mfsRows->isEmpty())
                <p class="lv-gw-sub">No MFS SMS received from the gateway phone yet.</p>
            @else
                <div class="lv-gw-table-wrap">
                    <table class="lv-gw-table">
                        <thead>
                            <tr>
                                <th>Provider</th>
                                <th>TrxID</th>
                                <th>Amount</th>
                                <th>Sender</th>
                                <th>Status</th>
                                <th>Received</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mfsRows as $mfs)
                                <tr>
                                    <td style="text-transform: uppercase; font-weight: 700;">{{ $mfs->provider }}</td>
                                    <td style="font-family: monospace; font-weight: 700;">{{ $mfs->trx_id }}</td>
                                    <td>৳{{ number_format($mfs->amount_poisha / 100, 2) }}</td>
                                    <td style="font-family: monospace;">{{ $mfs->sender_number ?: '—' }}</td>
                                    <td>
                                        <span class="lv-gw-pill lv-gw-pill-{{ $mfs->status }}">{{ strtoupper($mfs->status) }}</span>
                                    </td>
                                    <td class="lv-gw-sub">{{ $mfs->received_at?->diffForHumans() ?? $mfs->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
