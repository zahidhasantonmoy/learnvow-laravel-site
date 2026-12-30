<div class="space-y-3 max-h-[65vh] overflow-y-auto p-2">
    <div class="text-xs text-gray-500 border-b pb-2 mb-3 flex items-center flex-wrap gap-3">
        @php($pic = is_array($conversation->meta) ? ($conversation->meta['profile_pic'] ?? null) : null)
        @if($pic)
            <img src="{{ $pic }}" alt="{{ $conversation->customer_name ?: 'Customer' }}" class="w-9 h-9 rounded-full object-cover border" />
        @endif
        <span><strong>Channel:</strong> {{ ucfirst($conversation->channel) }}</span>
        <span><strong>Mode:</strong> {{ $conversation->mode }}</span>
        <span><strong>External ID:</strong> <code>{{ $conversation->external_user_id }}</code></span>
        @if($conversation->user)
            <span><strong>Linked Account:</strong> {{ $conversation->user->name }} (#{{ $conversation->user->id }})</span>
        @else
            <span><strong>Linked Account:</strong> Guest (Not OTP-linked)</span>
        @endif
    </div>

    @forelse($conversation->messages as $msg)
        <div class="rounded-lg p-3 border text-sm {{ $msg->direction === 'in' ? 'bg-gray-50 dark:bg-gray-800' : ($msg->sender_type === 'human_agent' ? 'bg-amber-50 dark:bg-amber-900/20 border-amber-300' : 'bg-sky-50 dark:bg-sky-900/20 border-sky-200') }}">
            <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                <span class="font-semibold uppercase">
                    {{ $msg->sender_type }}
                    @if($msg->model_used)
                        · <code>{{ $msg->model_used }}</code>
                    @endif
                </span>
                <span>{{ $msg->created_at?->format('Y-m-d H:i:s') }}</span>
            </div>
            <div class="whitespace-pre-wrap">{{ $msg->body }}</div>
            @if(!empty($msg->attachments))
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach($msg->attachments as $att)
                        @php($attType = $att['type'] ?? 'image')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs border {{ $attType === 'audio' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-200' : 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-900/30 dark:text-indigo-200' }}">
                            {{ $attType === 'audio' ? 'Voice message (audio)' : 'Image attachment ('.$attType.')' }}
                        </span>
                    @endforeach
                </div>
            @endif
            @if(!empty($msg->tool_calls))
                <div class="mt-2 pt-2 border-t text-xs text-gray-600 dark:text-gray-300">
                    <strong>Tools:</strong>
                    @foreach($msg->tool_calls as $tc)
                        <span class="inline-block mr-2 px-1.5 py-0.5 rounded bg-white dark:bg-gray-900 border">
                            {{ $tc['name'] ?? 'tool' }} ({{ !empty($tc['ok']) ? 'ok' : 'err' }})
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <p class="text-sm text-gray-500">No messages recorded yet.</p>
    @endforelse
</div>
