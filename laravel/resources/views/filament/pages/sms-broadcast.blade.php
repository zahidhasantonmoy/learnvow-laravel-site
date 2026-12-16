<x-filament-panels::page>
    <style>
        .lv-bc-wrap { display: flex; flex-direction: column; gap: 20px; }
        .lv-bc-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; align-items: start; }
        @media (max-width: 1024px) { .lv-bc-grid-2 { grid-template-columns: 1fr; } }
        .lv-bc-card { background: var(--lv-surface); border: 1px solid var(--lv-border); border-radius: 14px; padding: 20px; box-shadow: 0 1px 2px rgba(15,23,42,0.03); }
        .lv-bc-h2 { font-size: 16px; font-weight: 700; margin: 0 0 4px; color: var(--lv-ink); }
        .lv-bc-sub { font-size: 12px; color: var(--lv-ink-muted); margin: 0; }
        .lv-bc-field { margin-top: 12px; }
        .lv-bc-label { display: block; font-size: 12px; font-weight: 600; color: var(--lv-ink); margin-bottom: 5px; }
        .lv-bc-input, .lv-bc-select, .lv-bc-textarea { width: 100%; min-height: 42px; border: 1px solid var(--lv-border); border-radius: 10px; padding: 9px 12px; font-size: 13px; background: var(--lv-surface-mist); color: var(--lv-ink); box-sizing: border-box; }
        .lv-bc-input:focus, .lv-bc-select:focus, .lv-bc-textarea:focus { outline: none; border-color: var(--lv-primary); background: var(--lv-surface); }
        .lv-bc-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        @media (max-width: 640px) { .lv-bc-row { grid-template-columns: 1fr; } }
        .lv-bc-banner { padding: 12px 16px; border-radius: 12px; font-size: 12.5px; line-height: 1.5; border: 1px solid; margin-top: 12px; }
        .lv-bc-banner-warn { background: var(--lv-warn-bg); border-color: var(--lv-warn-border); color: var(--lv-warn-text); }
        .lv-bc-banner-danger { background: var(--lv-danger-bg); border-color: var(--lv-danger-border); color: var(--lv-danger-text); }
        .lv-bc-banner-info { background: var(--lv-primary-soft); border-color: var(--lv-primary); color: var(--lv-on-primary-soft); }
        .lv-bc-meta { display: flex; flex-wrap: wrap; gap: 10px; font-size: 11.5px; color: var(--lv-ink-muted); margin-top: 6px; }
        .lv-bc-chip { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 11.5px; font-weight: 600; background: var(--lv-surface-mist); color: var(--lv-ink); border: 1px solid var(--lv-border); cursor: pointer; }
        .lv-bc-chip:hover { border-color: var(--lv-primary); color: var(--lv-primary); }
        .lv-bc-picker { border: 1px solid var(--lv-border); border-radius: 10px; margin-top: 6px; overflow: hidden; }
        .lv-bc-picker-btn { display: flex; justify-content: space-between; width: 100%; padding: 8px 12px; text-align: left; font-size: 12.5px; background: var(--lv-surface); color: var(--lv-ink); border: none; border-bottom: 1px solid var(--lv-border); cursor: pointer; }
        .lv-bc-picker-btn:hover { background: var(--lv-primary-soft); }
        .lv-bc-preview-box { background: var(--lv-primary-soft); border: 1px dashed var(--lv-primary); border-radius: 10px; padding: 10px 12px; margin-top: 10px; font-size: 12px; color: var(--lv-on-primary-soft); }
        .lv-bc-table-wrap { overflow-x: auto; margin-top: 12px; }
        .lv-bc-table { width: 100%; border-collapse: collapse; font-size: 12.5px; text-align: left; }
        .lv-bc-table th { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--lv-ink-muted); padding: 10px 10px; border-bottom: 1px solid var(--lv-border); white-space: nowrap; }
        .lv-bc-table td { padding: 10px 10px; border-bottom: 1px solid var(--lv-border); vertical-align: middle; color: var(--lv-ink); }
        .lv-bc-pill { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .lv-bc-pill-completed { background: var(--lv-primary-soft); color: var(--lv-on-primary-soft); }
        .lv-bc-pill-sending, .lv-bc-pill-queued { background: var(--lv-secondary-soft); color: var(--lv-on-secondary-soft); }
        .lv-bc-pill-paused { background: var(--lv-warn-bg); color: var(--lv-warn-text); }
        .lv-bc-pill-cancelled { background: var(--lv-danger-bg); color: var(--lv-danger-text); }
        .lv-bc-btn-sm { padding: 4px 9px; border-radius: 7px; font-size: 11.5px; font-weight: 700; border: 1px solid; cursor: pointer; margin-right: 4px; }
    </style>

    <div class="lv-bc-wrap">
        {{-- Live Gateway Status Strip --}}
        <div class="lv-bc-banner {{ $heartbeat['is_online'] ? 'lv-bc-banner-info' : 'lv-bc-banner-warn' }}" style="margin-top: 0;">
            <strong>{{ __('support.broadcast.gateway_label') }}</strong>
            {{ $heartbeat['is_online'] ? '● '.__('support.broadcast.online') : '● '.__('support.broadcast.offline') }} ({{ $heartbeat['device_name'] }}) ·
            <strong>{{ __('support.broadcast.sim_balance') }}</strong> {{ \App\Support\BnNumeral::convert(number_format($availableSimBalance)) }} SMS ·
            {{ __('support.broadcast.priority_note') }}
        </div>

        <div class="lv-bc-grid-2">
            {{-- 1. Send Individual SMS / Email --}}
            <form wire:submit="sendIndividual" class="lv-bc-card">
                <h2 class="lv-bc-h2">{{ __('support.broadcast.individual_heading') }}</h2>
                <p class="lv-bc-sub">{{ __('support.broadcast.individual_desc') }}</p>

                <div class="lv-bc-field">
                    <label class="lv-bc-label">Quick User Search (Optional)</label>
                    <input type="text" wire:model.live.debounce.300ms="user_search" placeholder="Search by name, phone, or email..." class="lv-bc-input">
                    @if ($searchResults->isNotEmpty())
                        <div class="lv-bc-picker">
                            @foreach ($searchResults as $u)
                                <button type="button" wire:click="selectUser({{ $u->id }})" class="lv-bc-picker-btn">
                                    <span><strong>{{ $u->name }}</strong> ({{ $u->plan }})</span>
                                    <span style="color:#6b7280;">{{ $u->phone ?: 'No phone' }} · {{ $u->email ?: 'No email' }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="lv-bc-row lv-bc-field">
                    <div>
                        <label class="lv-bc-label">Channel</label>
                        <select wire:model.live="ind_channel" class="lv-bc-select">
                            <option value="sms">SMS Only</option>
                            <option value="email">Email Only</option>
                            <option value="both">SMS + Email</option>
                        </select>
                    </div>
                    <div>
                        <label class="lv-bc-label">Recipient Name (for {name})</label>
                        <input type="text" wire:model="ind_name" placeholder="e.g. Zahid" class="lv-bc-input">
                    </div>
                </div>

                <div class="lv-bc-row lv-bc-field">
                    @if (in_array($ind_channel, ['sms', 'both'], true))
                        <div>
                            <label class="lv-bc-label">Mobile Number (BD)</label>
                            <input type="text" wire:model="ind_phone" placeholder="017XXXXXXXX" class="lv-bc-input" required>
                        </div>
                    @endif
                    @if (in_array($ind_channel, ['email', 'both'], true))
                        <div>
                            <label class="lv-bc-label">Email Address</label>
                            <input type="email" wire:model="ind_email" placeholder="user@example.com" class="lv-bc-input" required>
                        </div>
                    @endif
                </div>

                @if (in_array($ind_channel, ['email', 'both'], true))
                    <div class="lv-bc-field">
                        <label class="lv-bc-label">Email Subject</label>
                        <input type="text" wire:model="ind_subject" class="lv-bc-input" required>
                    </div>
                @endif

                <div class="lv-bc-field">
                    <label class="lv-bc-label">Message (supports {name})</label>
                    <textarea wire:model.live="ind_message" rows="4" placeholder="প্রিয় {name}, আপনার অর্ডার কনফার্ম হয়েছে..." class="lv-bc-textarea" required></textarea>
                    @if (in_array($ind_channel, ['sms', 'both'], true))
                        <div class="lv-bc-meta">
                            <span>Encoding: <strong>{{ $indStats['encoding'] }}</strong></span>
                            <span>Chars: <strong>{{ $indStats['chars'] }}/{{ $indStats['max_single'] }}</strong></span>
                            <span>Segments: <strong>{{ $indStats['segments'] }} SMS</strong></span>
                        </div>
                    @endif
                </div>

                <div class="lv-bc-field">
                    <x-filament::button type="submit" color="primary">Send Individual Notification</x-filament::button>
                </div>
            </form>

            {{-- 2. Bulk Broadcast Composer --}}
            <form wire:submit="launchBroadcast" class="lv-bc-card">
                <h2 class="lv-bc-h2">2. Bulk Broadcast Campaign (SMS / Email)</h2>
                <p class="lv-bc-sub">Protected by slow carrier pacing (15–35s), Dual-SIM Round-Robin, OTP reserve & Spin-Tax uniqueness.</p>

                <div class="lv-bc-field">
                    <span class="lv-bc-label">Quick Starter Templates:</span>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        @foreach ($starterTemplates as $key => $tpl)
                            <button type="button" wire:click="applyStarterTemplate('{{ $key }}')" class="lv-bc-chip">{{ $tpl['label'] }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="lv-bc-row lv-bc-field">
                    <div>
                        <label class="lv-bc-label">Campaign Title</label>
                        <input type="text" wire:model="bc_title" placeholder="e.g. December New Books" class="lv-bc-input" required>
                    </div>
                    <div>
                        <label class="lv-bc-label">Channel</label>
                        <select wire:model.live="bc_channel" class="lv-bc-select">
                            <option value="sms">SMS Only</option>
                            <option value="email">Email Only (Unlimited, ৳0)</option>
                            <option value="both">SMS + Email (Best for Links)</option>
                        </select>
                    </div>
                </div>

                <div class="lv-bc-field">
                    <label class="lv-bc-label">Target Audience</label>
                    <select wire:model.live="bc_segment" class="lv-bc-select">
                        @foreach ($segments as $segKey => $segLabel)
                            <option value="{{ $segKey }}">{{ $segLabel }}</option>
                        @endforeach
                    </select>
                    <div class="lv-bc-meta">
                        <span>SMS Recipients: <strong>{{ number_format($smsRecipientsCount) }}</strong></span>
                        <span>Email Recipients: <strong>{{ number_format($emailRecipientsCount) }}</strong></span>
                        @if ($invalidCustomCount > 0)
                            <span style="color:#dc2626;">Invalid ignored: {{ $invalidCustomCount }}</span>
                        @endif
                    </div>
                </div>

                @if ($bc_segment === 'custom_numbers')
                    <div class="lv-bc-field">
                        <label class="lv-bc-label">Custom Phones / Emails (comma or new line separated)</label>
                        <textarea wire:model.live.debounce.400ms="bc_custom_contacts" rows="3" placeholder="01712345678, 01812345678&#10;reader@example.com" class="lv-bc-textarea"></textarea>
                    </div>
                @endif

                @if (in_array($bc_channel, ['sms', 'both'], true))
                    <div class="lv-bc-field">
                        <label class="lv-bc-label">SMS Message (supports {name} &amp; Spin-Tax {হ্যালো|প্রিয়})</label>
                        <textarea wire:model.live.debounce.250ms="bc_sms_message" rows="3" placeholder="{প্রিয়|হ্যালো} {name}, LearnVow-এ নতুন বই এসেছে!" class="lv-bc-textarea" required></textarea>
                        <div class="lv-bc-meta">
                            <span><strong>{{ $bcStats['encoding'] }}</strong></span>
                            <span>{{ $bcStats['chars'] }}/{{ $bcStats['max_single'] }} chars</span>
                            <span><strong>{{ $bcStats['segments'] }} seg/SMS</strong></span>
                            <span>Total Needed: <strong>{{ number_format($totalSmsSegmentsNeeded) }} SMS</strong></span>
                        </div>

                        @if ($bcStats['has_link'])
                            <div class="lv-bc-banner lv-bc-banner-danger">
                                <strong>Carrier Block Warning:</strong> Raw URLs (<code>http://</code> / <code>www.</code>) in bulk personal-SIM SMS often trigger BD operator spam blocks. Put links in the <strong>Email</strong> body instead!
                            </div>
                        @endif

                        @if ($balanceInsufficient)
                            <div class="lv-bc-banner lv-bc-banner-warn">
                                <strong>SIM Balance Warning:</strong> Needs ~{{ number_format($totalSmsSegmentsNeeded) }} SMS segments, but active SIM balance is {{ number_format($availableSimBalance) }} SMS. Top up your SIM bundle or use Email Only.
                            </div>
                        @endif

                        @if (! empty($samplePreviews))
                            <div class="lv-bc-preview-box">
                                <strong>Live Spin-Tax / {name} Preview:</strong>
                                @foreach ($samplePreviews as $idx => $prev)
                                    <div style="margin-top:4px;">{{ $idx + 1 }}. {{ $prev }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if (in_array($bc_channel, ['email', 'both'], true))
                    <div class="lv-bc-field">
                        <label class="lv-bc-label">Email Subject</label>
                        <input type="text" wire:model="bc_subject" placeholder="LearnVow-এ নতুন বই এসেছে!" class="lv-bc-input" required>
                    </div>
                    <div class="lv-bc-field">
                        <label class="lv-bc-label">Email Body (clickable links &amp; long text safe here!)</label>
                        <textarea wire:model="bc_email_body" rows="4" placeholder="প্রিয় {name}, বিস্তারিত এখানে লিখুন..." class="lv-bc-textarea" @if($bc_channel === 'email') required @endif></textarea>
                    </div>
                @endif

                <div class="lv-bc-row lv-bc-field">
                    <div>
                        <label class="lv-bc-label">Schedule Start (Optional, BD Time)</label>
                        <input type="datetime-local" wire:model="bc_scheduled_at" class="lv-bc-input">
                    </div>
                    <div style="display:flex;align-items:center;padding-top:20px;">
                        <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;cursor:pointer;">
                            <input type="checkbox" wire:model="bc_respect_quiet_hours">
                            <span>Auto-pause at night (10 PM – 8 AM BD)</span>
                        </label>
                    </div>
                </div>

                <div class="lv-bc-field">
                    <x-filament::button type="submit" color="warning">Launch Broadcast Campaign</x-filament::button>
                </div>
            </form>
        </div>

        {{-- 3. Campaign History & Live Progress --}}
        <div class="lv-bc-card">
            <h2 class="lv-bc-h2">Broadcast Campaign History (Last 20)</h2>
            @if ($campaigns->isEmpty())
                <p class="lv-bc-sub">No broadcast campaigns launched yet.</p>
            @else
                <div class="lv-bc-table-wrap">
                    <table class="lv-bc-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Campaign</th>
                                <th>Channel</th>
                                <th>Status</th>
                                <th>SMS Progress</th>
                                <th>Email Progress</th>
                                <th>By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($campaigns as $c)
                                <tr>
                                    <td style="font-family:monospace;">{{ $c->id }}</td>
                                    <td>
                                        <div style="font-weight:700;">{{ $c->title }}</div>
                                        <div class="lv-bc-sub">{{ $segments[$c->audience_segment] ?? $c->audience_segment }} · {{ $c->created_at?->diffForHumans() }}</div>
                                    </td>
                                    <td style="text-transform:uppercase;font-weight:700;">{{ $c->channel }}</td>
                                    <td><span class="lv-bc-pill lv-bc-pill-{{ $c->status }}">{{ strtoupper($c->status) }}</span></td>
                                    <td>
                                        @if ($c->total_sms_recipients > 0)
                                            <strong>{{ $c->sms_sent_count }}/{{ $c->total_sms_recipients }}</strong> sent
                                            @if ($c->sms_pending_count > 0) · {{ $c->sms_pending_count }} pending @endif
                                            @if ($c->sms_failed_count > 0) · <span style="color:#dc2626;">{{ $c->sms_failed_count }} failed</span> @endif
                                        @else
                                            <span class="lv-bc-sub">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($c->total_email_recipients > 0)
                                            <strong>{{ $c->email_sent_count }}/{{ $c->total_email_recipients }}</strong> sent
                                            @if ($c->email_failed_count > 0) · <span style="color:#dc2626;">{{ $c->email_failed_count }} failed</span> @endif
                                        @else
                                            <span class="lv-bc-sub">—</span>
                                        @endif
                                    </td>
                                    <td class="lv-bc-sub">{{ $c->creator?->name ?? 'System' }}</td>
                                    <td style="white-space:nowrap;">
                                        @if (in_array($c->status, ['queued', 'sending'], true))
                                            <button type="button" wire:click="pauseCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:#fffbeb;color:#92400e;border-color:#fde68a;">Pause</button>
                                        @elseif ($c->status === 'paused')
                                            <button type="button" wire:click="resumeCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:#ecfdf5;color:#065f46;border-color:#a7f3d0;">Resume</button>
                                        @endif
                                        @if (in_array($c->status, ['queued', 'sending', 'paused'], true))
                                            <button type="button" wire:click="cancelCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:#fef2f2;color:#991b1b;border-color:#fecaca;">Cancel</button>
                                        @endif
                                        @if ($c->sms_failed_count > 0)
                                            <button type="button" wire:click="retryFailedCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:#eff6ff;color:#1e40af;border-color:#bfdbfe;">Retry Failed</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
