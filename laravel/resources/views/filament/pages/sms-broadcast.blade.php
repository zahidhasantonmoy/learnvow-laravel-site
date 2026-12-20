@php
    use App\Support\BnNumeral;

    $deviceNameLabel = $heartbeat['device_name'] === 'Not paired yet'
        ? __('support.broadcast.not_paired')
        : $heartbeat['device_name'];
@endphp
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
        .lv-bc-input, .lv-bc-select, .lv-bc-textarea { width: 100%; min-height: 44px; border: 1px solid var(--lv-border); border-radius: 10px; padding: 9px 12px; font-size: 13px; background: var(--lv-surface-mist); color: var(--lv-ink); box-sizing: border-box; }
        .lv-bc-input:focus, .lv-bc-select:focus, .lv-bc-textarea:focus { outline: none; border-color: var(--lv-primary); background: var(--lv-surface); }
        .lv-bc-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        @media (max-width: 640px) { .lv-bc-row { grid-template-columns: 1fr; } }
        .lv-bc-banner { padding: 12px 16px; border-radius: 12px; font-size: 12.5px; line-height: 1.5; border: 1px solid; margin-top: 12px; }
        .lv-bc-banner-warn { background: var(--lv-secondary-soft); border-color: var(--lv-secondary); color: var(--lv-on-secondary-soft); }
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

    <div class="lv-bc-wrap lv-page">
        <div class="lv-bc-banner {{ $heartbeat['is_online'] ? 'lv-bc-banner-info' : 'lv-bc-banner-warn' }}" style="margin-top: 0;">
            <strong>{{ __('support.broadcast.gateway_label') }}</strong>
            {{ $heartbeat['is_online'] ? '● '.__('support.broadcast.online') : '● '.__('support.broadcast.offline') }} ({{ $deviceNameLabel }}) ·
            <strong>{{ __('support.broadcast.sim_balance') }}</strong> {{ __('support.broadcast.sms_unit', ['count' => BnNumeral::convert(number_format($availableSimBalance))]) }} ·
            {{ __('support.broadcast.priority_note') }}
        </div>

        <div class="lv-bc-grid-2">
            <form wire:submit="sendIndividual" class="lv-bc-card">
                <h2 class="lv-bc-h2">{{ __('support.broadcast.individual_heading') }}</h2>
                <p class="lv-bc-sub">{{ __('support.broadcast.individual_desc') }}</p>

                <div class="lv-bc-field">
                    <label for="bc_user_search" class="lv-bc-label">{{ __('support.broadcast.search_label') }}</label>
                    <input id="bc_user_search" type="text" wire:model.live.debounce.300ms="user_search" placeholder="{{ __('support.broadcast.search_placeholder') }}" class="lv-bc-input">
                    @if ($searchResults->isNotEmpty())
                        <div class="lv-bc-picker">
                            @foreach ($searchResults as $u)
                                <button type="button" wire:click="selectUser({{ $u->id }})" class="lv-bc-picker-btn">
                                    <span><strong>{{ $u->name }}</strong> ({{ $u->plan }})</span>
                                    <span style="color:var(--lv-ink-muted);">{{ $u->phone ?: __('support.broadcast.no_phone') }} · {{ $u->email ?: __('support.broadcast.no_email') }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="lv-bc-row lv-bc-field">
                    <div>
                        <label for="ind_channel" class="lv-bc-label">{{ __('support.broadcast.channel') }}</label>
                        <select id="ind_channel" wire:model.live="ind_channel" class="lv-bc-select">
                            <option value="sms">{{ __('support.broadcast.channel_sms') }}</option>
                            <option value="email">{{ __('support.broadcast.channel_email') }}</option>
                            <option value="both">{{ __('support.broadcast.channel_both') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="ind_name" class="lv-bc-label">{{ __('support.broadcast.recipient_name') }}</label>
                        <input id="ind_name" type="text" wire:model="ind_name" placeholder="{{ __('support.broadcast.recipient_name_placeholder') }}" class="lv-bc-input">
                    </div>
                </div>

                <div class="lv-bc-row lv-bc-field">
                    @if (in_array($ind_channel, ['sms', 'both'], true))
                        <div>
                            <label for="ind_phone" class="lv-bc-label">{{ __('support.broadcast.mobile_bd') }}</label>
                            <input id="ind_phone" type="text" wire:model="ind_phone" placeholder="{{ __('support.broadcast.phone_placeholder') }}" class="lv-bc-input" required>
                        </div>
                    @endif
                    @if (in_array($ind_channel, ['email', 'both'], true))
                        <div>
                            <label for="ind_email" class="lv-bc-label">{{ __('support.broadcast.email_address') }}</label>
                            <input id="ind_email" type="email" wire:model="ind_email" placeholder="user@example.com" class="lv-bc-input" required>
                        </div>
                    @endif
                </div>

                @if (in_array($ind_channel, ['email', 'both'], true))
                    <div class="lv-bc-field">
                        <label for="ind_subject" class="lv-bc-label">{{ __('support.broadcast.email_subject') }}</label>
                        <input id="ind_subject" type="text" wire:model="ind_subject" class="lv-bc-input" required>
                    </div>
                @endif

                <div class="lv-bc-field">
                    <label for="ind_message" class="lv-bc-label">{{ __('support.broadcast.message_label') }}</label>
                    <textarea id="ind_message" wire:model.live="ind_message" rows="4" placeholder="{{ __('support.broadcast.message_placeholder') }}" class="lv-bc-textarea" required></textarea>
                    @if (in_array($ind_channel, ['sms', 'both'], true))
                        <div class="lv-bc-meta">
                            <span>{{ __('support.broadcast.encoding') }} <strong>{{ $indStats['encoding'] }}</strong></span>
                            <span>{{ __('support.broadcast.chars') }} <strong>{{ BnNumeral::convert($indStats['chars']) }}/{{ BnNumeral::convert($indStats['max_single']) }}</strong></span>
                            <span>{{ __('support.broadcast.segments') }} <strong>{{ __('support.broadcast.sms_unit', ['count' => BnNumeral::convert($indStats['segments'])]) }}</strong></span>
                        </div>
                    @endif
                </div>

                <div class="lv-bc-field">
                    <x-filament::button type="submit" color="primary" style="min-height:44px;">{{ __('support.broadcast.send_individual_btn') }}</x-filament::button>
                </div>
            </form>

            <form wire:submit="launchBroadcast" class="lv-bc-card">
                <h2 class="lv-bc-h2">{{ __('support.broadcast.bulk_heading') }}</h2>
                <p class="lv-bc-sub">{{ __('support.broadcast.bulk_desc') }}</p>

                <div class="lv-bc-field">
                    <span class="lv-bc-label">{{ __('support.broadcast.starter_templates') }}</span>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        @foreach ($starterTemplates as $key => $tpl)
                            <button type="button" wire:click="applyStarterTemplate('{{ $key }}')" class="lv-bc-chip">{{ $tpl['label'] }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="lv-bc-row lv-bc-field">
                    <div>
                        <label for="bc_title" class="lv-bc-label">{{ __('support.broadcast.campaign_title') }}</label>
                        <input id="bc_title" type="text" wire:model="bc_title" placeholder="{{ __('support.broadcast.campaign_title_placeholder') }}" class="lv-bc-input" required>
                    </div>
                    <div>
                        <label for="bc_channel" class="lv-bc-label">{{ __('support.broadcast.channel') }}</label>
                        <select id="bc_channel" wire:model.live="bc_channel" class="lv-bc-select">
                            <option value="sms">{{ __('support.broadcast.channel_sms') }}</option>
                            <option value="email">{{ __('support.broadcast.channel_email_free') }}</option>
                            <option value="both">{{ __('support.broadcast.channel_both_links') }}</option>
                        </select>
                    </div>
                </div>

                <div class="lv-bc-field">
                    <label for="bc_segment" class="lv-bc-label">{{ __('support.broadcast.target_audience') }}</label>
                    <select id="bc_segment" wire:model.live="bc_segment" class="lv-bc-select">
                        @foreach ($segments as $segKey => $segLabel)
                            <option value="{{ $segKey }}">{{ $segLabel }}</option>
                        @endforeach
                    </select>
                    <div class="lv-bc-meta">
                        <span>{{ __('support.broadcast.sms_recipients') }} <strong>{{ BnNumeral::convert(number_format($smsRecipientsCount)) }}</strong></span>
                        <span>{{ __('support.broadcast.email_recipients') }} <strong>{{ BnNumeral::convert(number_format($emailRecipientsCount)) }}</strong></span>
                        @if ($invalidCustomCount > 0)
                            <span style="color:var(--lv-danger-text);">{{ __('support.broadcast.invalid_ignored') }} {{ BnNumeral::convert($invalidCustomCount) }}</span>
                        @endif
                    </div>
                </div>

                @if ($bc_segment === 'custom_numbers')
                    <div class="lv-bc-field">
                        <label for="bc_custom_contacts" class="lv-bc-label">{{ __('support.broadcast.custom_contacts') }}</label>
                        <textarea id="bc_custom_contacts" wire:model.live.debounce.400ms="bc_custom_contacts" rows="3" placeholder="01712345678, 01812345678&#10;reader@example.com" class="lv-bc-textarea"></textarea>
                    </div>
                @endif

                @if (in_array($bc_channel, ['sms', 'both'], true))
                    <div class="lv-bc-field">
                        <label for="bc_sms_message" class="lv-bc-label">{{ __('support.broadcast.bulk_sms_label') }}</label>
                        <textarea id="bc_sms_message" wire:model.live.debounce.250ms="bc_sms_message" rows="3" placeholder="{প্রিয়|হ্যালো} {name}, LearnVow-এ নতুন বই এসেছে!" class="lv-bc-textarea" required></textarea>
                        <div class="lv-bc-meta">
                            <span><strong>{{ $bcStats['encoding'] }}</strong></span>
                            <span>{{ __('support.broadcast.chars_unit', ['chars' => BnNumeral::convert($bcStats['chars']), 'max' => BnNumeral::convert($bcStats['max_single'])]) }}</span>
                            <span><strong>{{ __('support.broadcast.seg_unit', ['seg' => BnNumeral::convert($bcStats['segments'])]) }}</strong></span>
                            <span>{{ __('support.broadcast.total_needed') }} <strong>{{ __('support.broadcast.sms_unit', ['count' => BnNumeral::convert(number_format($totalSmsSegmentsNeeded))]) }}</strong></span>
                        </div>

                        @if ($bcStats['has_link'])
                            <div class="lv-bc-banner lv-bc-banner-danger">
                                <strong>{{ __('support.broadcast.carrier_warning_title') }}</strong> {{ __('support.broadcast.carrier_warning_body') }}
                            </div>
                        @endif

                        @if ($balanceInsufficient)
                            <div class="lv-bc-banner lv-bc-banner-warn">
                                <strong>{{ __('support.broadcast.sim_warning_title') }}</strong>
                                {{ __('support.broadcast.sim_warning_body', ['needed' => BnNumeral::convert(number_format($totalSmsSegmentsNeeded)), 'available' => BnNumeral::convert(number_format($availableSimBalance))]) }}
                            </div>
                        @endif

                        @if (! empty($samplePreviews))
                            <div class="lv-bc-preview-box">
                                <strong>{{ __('support.broadcast.preview_heading') }}</strong>
                                @foreach ($samplePreviews as $idx => $prev)
                                    <div style="margin-top:4px;">{{ BnNumeral::convert($idx + 1) }}. {{ $prev }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif

                @if (in_array($bc_channel, ['email', 'both'], true))
                    <div class="lv-bc-field">
                        <label for="bc_subject" class="lv-bc-label">{{ __('support.broadcast.email_subject') }}</label>
                        <input id="bc_subject" type="text" wire:model="bc_subject" placeholder="LearnVow-এ নতুন বই এসেছে!" class="lv-bc-input" required>
                    </div>
                    <div class="lv-bc-field">
                        <label for="bc_email_body" class="lv-bc-label">{{ __('support.broadcast.email_body_label') }}</label>
                        <textarea id="bc_email_body" wire:model="bc_email_body" rows="4" placeholder="{{ __('support.broadcast.email_body_placeholder') }}" class="lv-bc-textarea" @if($bc_channel === 'email') required @endif></textarea>
                    </div>
                @endif

                <div class="lv-bc-row lv-bc-field">
                    <div>
                        <label for="bc_scheduled_at" class="lv-bc-label">{{ __('support.broadcast.schedule_label') }}</label>
                        <input id="bc_scheduled_at" type="datetime-local" wire:model="bc_scheduled_at" class="lv-bc-input">
                    </div>
                    <div style="display:flex;align-items:center;padding-top:20px;">
                        <label for="bc_respect_quiet_hours" style="display:flex;align-items:center;gap:8px;font-size:12.5px;cursor:pointer;">
                            <input id="bc_respect_quiet_hours" type="checkbox" wire:model="bc_respect_quiet_hours">
                            <span>{{ __('support.broadcast.quiet_hours_label') }}</span>
                        </label>
                    </div>
                </div>

                <div class="lv-bc-field">
                    <x-filament::button type="submit" color="primary" style="min-height:44px;">{{ __('support.broadcast.launch_btn') }}</x-filament::button>
                </div>
            </form>
        </div>

        <div class="lv-bc-card">
            <h2 class="lv-bc-h2">{{ __('support.broadcast.history_heading') }}</h2>
            @if ($campaigns->isEmpty())
                <p class="lv-bc-sub">{{ __('support.broadcast.empty_history') }}</p>
            @else
                <div class="lv-bc-table-wrap">
                    <table class="lv-bc-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('support.broadcast.col_campaign') }}</th>
                                <th>{{ __('support.broadcast.col_channel') }}</th>
                                <th>{{ __('support.broadcast.col_status') }}</th>
                                <th>{{ __('support.broadcast.col_sms_progress') }}</th>
                                <th>{{ __('support.broadcast.col_email_progress') }}</th>
                                <th>{{ __('support.broadcast.col_by') }}</th>
                                <th>{{ __('support.broadcast.col_actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($campaigns as $c)
                                <tr>
                                    <td class="lv-mono">{{ BnNumeral::convert($c->id) }}</td>
                                    <td>
                                        <div style="font-weight:700;">{{ $c->title }}</div>
                                        <div class="lv-bc-sub">{{ $segments[$c->audience_segment] ?? $c->audience_segment }} · {{ $c->created_at?->diffForHumans() }}</div>
                                    </td>
                                    <td style="text-transform:uppercase;font-weight:700;">{{ $c->channel }}</td>
                                    <td><span class="lv-bc-pill lv-bc-pill-{{ $c->status }}">{{ strtoupper($c->status) }}</span></td>
                                    <td>
                                        @if ($c->total_sms_recipients > 0)
                                            <strong>{{ BnNumeral::convert($c->sms_sent_count) }}/{{ BnNumeral::convert($c->total_sms_recipients) }}</strong> {{ __('support.broadcast.sent_label') }}
                                            @if ($c->sms_pending_count > 0) · {{ BnNumeral::convert($c->sms_pending_count) }} {{ __('support.broadcast.pending_label') }} @endif
                                            @if ($c->sms_failed_count > 0) · <span style="color:var(--lv-danger-text);">{{ BnNumeral::convert($c->sms_failed_count) }} {{ __('support.broadcast.failed_label') }}</span> @endif
                                        @else
                                            <span class="lv-bc-sub">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($c->total_email_recipients > 0)
                                            <strong>{{ BnNumeral::convert($c->email_sent_count) }}/{{ BnNumeral::convert($c->total_email_recipients) }}</strong> {{ __('support.broadcast.sent_label') }}
                                            @if ($c->email_failed_count > 0) · <span style="color:var(--lv-danger-text);">{{ BnNumeral::convert($c->email_failed_count) }} {{ __('support.broadcast.failed_label') }}</span> @endif
                                        @else
                                            <span class="lv-bc-sub">—</span>
                                        @endif
                                    </td>
                                    <td class="lv-bc-sub">{{ $c->creator?->name ?? __('support.broadcast.system') }}</td>
                                    <td style="white-space:nowrap;">
                                        @if (in_array($c->status, ['queued', 'sending'], true))
                                            <button type="button" wire:click="pauseCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:var(--lv-secondary-soft);color:var(--lv-on-secondary-soft);border-color:var(--lv-secondary);">{{ __('support.broadcast.pause') }}</button>
                                        @elseif ($c->status === 'paused')
                                            <button type="button" wire:click="resumeCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:var(--lv-primary-soft);color:var(--lv-on-primary-soft);border-color:var(--lv-primary);">{{ __('support.broadcast.resume') }}</button>
                                        @endif
                                        @if (in_array($c->status, ['queued', 'sending', 'paused'], true))
                                            <button type="button" wire:click="cancelCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:var(--lv-danger-bg);color:var(--lv-danger-text);border-color:var(--lv-danger-border);">{{ __('support.broadcast.cancel') }}</button>
                                        @endif
                                        @if ($c->sms_failed_count > 0)
                                            <button type="button" wire:click="retryFailedCampaign({{ $c->id }})" class="lv-bc-btn-sm" style="background:var(--lv-surface-mist);color:var(--lv-primary);border-color:var(--lv-border);">{{ __('support.broadcast.retry_failed') }}</button>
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
