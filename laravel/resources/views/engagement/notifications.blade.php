@extends('layouts.app', [
    'title' => __('engagement.notifications.title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.notifications.title') }}</h1>
                <p class="text-xs text-navy/70">{{ \App\Support\BnNumeral::convert($unreadCount) }} unread</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read_all') }}">
                    @csrf
                    <button type="submit" class="min-h-11 px-4 rounded-xl border border-brand text-brand-deep bg-surface text-xs font-semibold cursor-pointer">
                        {{ __('engagement.notifications.mark_all_read') }}
                    </button>
                </form>
            @endif
        </div>

        @if ($notifications->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                {{ __('engagement.notifications.empty') }}
            </div>
        @else
            <ul class="space-y-3">
                @foreach ($notifications as $notification)
                    @php
                        $payload = (array) $notification->data;
                    @endphp
                    <li class="rounded-2xl border p-5 flex flex-wrap items-start justify-between gap-3 {{ $notification->read_at === null ? 'bg-brand-soft/40 border-brand/30' : 'bg-surface border-border-warm' }}">
                        <div class="space-y-1 max-w-xl">
                            <p class="font-semibold text-sm text-brand-deep">{{ $payload['title'] ?? 'LearnVow Update' }}</p>
                            <p class="text-sm text-navy/85">{{ $payload['body'] ?? '' }}</p>
                            <p class="text-[11px] text-navy/60">{{ $notification->created_at?->diffForHumans() }}</p>
                            @if (! empty($payload['action_url']))
                                <a href="{{ $payload['action_url'] }}" class="inline-block text-xs font-semibold text-brand hover:underline pt-1">Open →</a>
                            @endif
                        </div>
                        @if ($notification->read_at === null)
                            <form method="POST" action="{{ route('notifications.read', ['id' => $notification->id]) }}">
                                @csrf
                                <button type="submit" class="min-h-12 px-3 rounded-lg border border-border-warm bg-paper text-xs font-semibold text-navy cursor-pointer">
                                    {{ __('engagement.notifications.mark_read') }}
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
