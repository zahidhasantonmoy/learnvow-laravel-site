<div class="space-y-4 text-sm">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Metadata Check</div>
            <dl class="mt-2 space-y-1">
                <div><dt class="inline font-medium">Title (BN):</dt> <dd class="inline">{{ $book->title }}</dd></div>
                <div><dt class="inline font-medium">Title (EN):</dt> <dd class="inline">{{ $book->title_en ?: '—' }}</dd></div>
                <div><dt class="inline font-medium">Slug:</dt> <dd class="inline font-mono text-xs">{{ $book->slug }}</dd></div>
                <div><dt class="inline font-medium">Author:</dt> <dd class="inline">{{ $book->author?->pen_name ?? '—' }}</dd></div>
                <div><dt class="inline font-medium">Category:</dt> <dd class="inline">{{ $book->category?->name ?? '—' }}</dd></div>
                <div><dt class="inline font-medium">Format:</dt> <dd class="inline">{{ $book->book_type }}</dd></div>
                <div><dt class="inline font-medium">Price:</dt> <dd class="inline">{{ $book->is_free ? 'Free' : '৳'.number_format($book->price_bdt / 100, 2) }}</dd></div>
                <div><dt class="inline font-medium">Sample %:</dt> <dd class="inline">{{ $book->sample_percent }}%</dd></div>
                <div><dt class="inline font-medium">Flags:</dt>
                    <dd class="inline">
                        {{ $book->is_public_domain ? 'Public Domain · ' : '' }}
                        {{ $book->is_subscription_included ? 'Premium Included · ' : '' }}
                        {{ $book->bd_pod ? 'BD POD · ' : '' }}
                        {{ $book->intl_pod ? 'Intl POD · ' : '' }}
                        {{ $book->print_pdf ? 'Print PDF' : '' }}
                    </dd>
                </div>
            </dl>
        </div>

        <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
            <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Uploaded Private Files (Paths Redacted)</div>
            @if($files->isEmpty())
                <p class="mt-2 text-amber-600">No files uploaded yet.</p>
            @else
                <ul class="mt-2 space-y-1.5">
                    @foreach($files as $file)
                        <li class="flex items-center justify-between rounded bg-gray-50 px-2 py-1 dark:bg-gray-800">
                            <span class="font-medium uppercase">{{ $file->type }}</span>
                            <span class="text-xs text-gray-500">{{ $file->mime_type ?: 'unknown' }} · {{ number_format(($file->size_bytes ?? 0) / 1024, 1) }} KB</span>
                            <span class="text-xs {{ $file->is_active ? 'text-emerald-600' : 'text-gray-400' }}">{{ $file->is_active ? 'Active' : 'Inactive' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-3 text-xs text-gray-500">
                Extracted Chapters: <strong>{{ $chapterCount }}</strong>
            </div>
        </div>
    </div>

    <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
        <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">Description & Sample Excerpt</div>
        <p class="mt-2 whitespace-pre-line text-gray-700 dark:text-gray-200">{{ \Illuminate\Support\Str::limit((string) ($book->description ?: 'No description provided.'), 600) }}</p>
        @if($book->sample_excerpt)
            <div class="mt-3 border-t border-gray-200 pt-2 dark:border-gray-700">
                <div class="text-xs font-medium text-gray-500">Sample Excerpt Preview:</div>
                <p class="mt-1 whitespace-pre-line text-gray-600 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($book->sample_excerpt, 500) }}</p>
            </div>
        @endif
    </div>
</div>
