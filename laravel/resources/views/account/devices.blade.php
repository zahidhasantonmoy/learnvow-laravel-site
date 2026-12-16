@extends('layouts.app', ['title' => __('drm.devices.title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('drm.devices.title') }}</h1>
                <p class="text-sm text-navy/75 mt-1">
                    {{ __('drm.devices.subtitle', ['max' => \App\Support\BnNumeral::convert($maxDevices)]) }}
                </p>
            </div>
            <span class="px-4 py-2 rounded-full bg-brand-soft text-brand-deep text-sm font-bold">
                {{ __('drm.devices.active_counter', [
                    'active' => \App\Support\BnNumeral::convert($activeCount),
                    'max' => \App\Support\BnNumeral::convert($maxDevices),
                ]) }}
            </span>
        </div>

        @if ($devices->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                {{ __('drm.devices.empty') }}
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($devices as $device)
                    @php
                        $isCurrentDevice = ! empty($currentDeviceId) && $device->device_id === $currentDeviceId;
                    @endphp
                    <li class="rounded-2xl bg-surface border {{ $isCurrentDevice ? 'border-brand ring-1 ring-brand/30' : 'border-border-warm' }} p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-bold text-navy">{{ $device->device_name ?: ucfirst((string) $device->platform) }}</p>
                                @if ($isCurrentDevice)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-deep text-paper">
                                        This device
                                    </span>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $device->revoked_at === null ? 'bg-brand-soft text-brand-deep' : 'bg-red-50 text-red-800' }}">
                                    {{ $device->revoked_at === null ? __('drm.devices.status_active') : __('drm.devices.status_revoked') }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-paper-alt border border-border-warm text-[11px] uppercase font-semibold text-navy/75">
                                    {{ $device->platform }}
                                </span>
                            </div>
                            <p class="text-xs font-mono text-navy/65">{{ $device->device_id }}</p>
                            @if ($device->last_seen_at)
                                <p class="text-xs text-navy/70">{{ __('drm.devices.last_seen') }}: {{ $device->last_seen_at->format('d M Y, H:i') }}</p>
                            @endif
                        </div>

                        @if ($device->revoked_at === null)
                            <form
                                method="POST"
                                action="{{ route('account.devices.destroy', $device) }}"
                                @if ($isCurrentDevice) onsubmit="return confirm('This is your current device. Removing it will sign you out on this browser. Continue?')" @endif
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-12 px-4 rounded-xl border border-red-300 bg-red-50 hover:bg-red-100 text-red-800 text-sm font-semibold transition cursor-pointer">
                                    {{ __('drm.devices.remove_btn') }}
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
