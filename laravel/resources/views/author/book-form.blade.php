@php
    $isEdit = $book !== null;
    $pageTitle = ($isEdit ? __('author.publish.edit_title') : __('author.publish.create_title')).' | '.__('learnvow.brand');
    $selectedTagIds = old('tag_ids', $book ? $book->tags->pluck('id')->all() : []);
@endphp

@extends('layouts.app', ['title' => $pageTitle, 'noIndex' => true])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">
            {{ $isEdit ? __('author.publish.edit_title') : __('author.publish.create_title') }}
        </h1>

        @include('author._nav')

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ $isEdit ? route('author.books.update', $book) : route('author.books.store') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('author.publish.metadata_section') }}</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="title" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.title_bn') }}</label>
                    <input id="title" type="text" name="title" value="{{ old('title', $book?->title) }}" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="title_en" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.title_en') }}</label>
                    <input id="title_en" type="text" name="title_en" value="{{ old('title_en', $book?->title_en) }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="description" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.description_bn') }}</label>
                    <textarea id="description" name="description" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-border-warm bg-paper text-sm">{{ old('description', $book?->description) }}</textarea>
                </div>
                <div>
                    <label for="description_en" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.description_en') }}</label>
                    <textarea id="description_en" name="description_en" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-border-warm bg-paper text-sm">{{ old('description_en', $book?->description_en) }}</textarea>
                </div>
            </div>

            <div>
                <label for="sample_excerpt" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.sample_excerpt') }}</label>
                <textarea id="sample_excerpt" name="sample_excerpt" rows="3" class="w-full px-3.5 py-2.5 rounded-xl border border-border-warm bg-paper text-sm">{{ old('sample_excerpt', $book?->sample_excerpt) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="category_id" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.category') }}</label>
                    <select id="category_id" name="category_id" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        <option value="">—</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id', $book?->category_id) === $cat->id)>{{ $cat->name }} ({{ $cat->name_en }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="language" class="block text-xs font-bold text-navy mb-1">{{ app()->getLocale() === 'bn' ? 'বইয়ের ভাষা' : 'Book Language' }}</label>
                    <select id="language" name="language" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                        <option value="bn" @selected(old('language', $book?->language ?? 'bn') === 'bn')>বাংলা (BN)</option>
                        <option value="en" @selected(old('language', $book?->language) === 'en')>English (EN)</option>
                    </select>
                </div>
                <div>
                    <label for="book_type" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.book_type') }}</label>
                    <select id="book_type" name="book_type" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                        <option value="ebook" @selected(old('book_type', $book?->book_type ?? 'ebook') === 'ebook')>{{ __('author.publish.type_ebook') }}</option>
                        <option value="audiobook" @selected(old('book_type', $book?->book_type) === 'audiobook')>{{ __('author.publish.type_audiobook') }}</option>
                        <option value="both" @selected(old('book_type', $book?->book_type) === 'both')>{{ __('author.publish.type_both') }}</option>
                    </select>
                </div>
                <div>
                    <label for="price_bdt_decimal" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.price_bdt') }}</label>
                    <input id="price_bdt_decimal" type="number" step="0.01" min="0" max="50000" name="price_bdt_decimal" value="{{ old('price_bdt_decimal', $book ? number_format($book->price_bdt / 100, 2, '.', '') : '150.00') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>

            @php
                $effectiveMaxSample = (int) ($maxSamplePercent ?? app(\App\Services\AdminOperationsService::class)->currentSettings()['max_sample_percent'] ?? 50);
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="sample_percent" class="block text-xs font-bold text-navy mb-1">
                        {{ app()->getLocale() === 'bn' ? "ফ্রি নমুনা % (৫–{$effectiveMaxSample}%)" : "Free Sample % (5–{$effectiveMaxSample}%)" }}
                    </label>
                    <input id="sample_percent" type="number" min="5" max="{{ $effectiveMaxSample }}" name="sample_percent" value="{{ old('sample_percent', $book?->sample_percent ?? 10) }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.tags') }}</label>
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach ($tags as $tag)
                            <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-paper border border-border-warm text-xs cursor-pointer">
                                <input type="checkbox" name="tag_ids[]" value="{{ $tag->id }}" @checked(in_array($tag->id, $selectedTagIds)) class="accent-brand">
                                <span>{{ $tag->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
                <label class="flex items-center gap-2 text-sm text-navy cursor-pointer">
                    <input type="checkbox" name="is_free" value="1" @checked(old('is_free', $book?->is_free)) class="accent-brand">
                    <span>{{ __('author.publish.is_free') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-navy cursor-pointer">
                    <input type="checkbox" name="is_public_domain" value="1" @checked(old('is_public_domain', $book?->is_public_domain)) class="accent-brand">
                    <span>{{ __('author.publish.is_public_domain') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm text-navy cursor-pointer">
                    <input type="checkbox" name="is_subscription_included" value="1" @checked(old('is_subscription_included', $book?->is_subscription_included ?? true)) class="accent-brand">
                    <span>{{ __('author.publish.is_subscription_included') }}</span>
                </label>
            </div>

            <div class="rounded-xl bg-paper-alt border border-border-warm p-4 space-y-2">
                <p class="text-xs font-bold uppercase text-brand-deep">{{ __('author.publish.print_options') }}</p>
                {{-- intl_pod exists in schema but stays hidden in UI until international launch --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="bd_pod" value="1" @checked(old('bd_pod', $book?->bd_pod)) class="accent-brand">
                        <span>{{ __('author.publish.bd_pod') }}</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="print_pdf" value="1" @checked(old('print_pdf', $book?->print_pdf)) class="accent-brand">
                        <span>{{ __('author.publish.print_pdf') }}</span>
                    </label>
                </div>
            </div>

            <div class="rounded-xl bg-paper-alt border border-border-warm p-4 space-y-3">
                <p class="text-xs font-bold uppercase text-brand-deep">{{ __('author.publish.preorder_section') }}</p>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="is_preorder" value="1" @checked(old('is_preorder', $book?->is_preorder)) class="accent-brand">
                    <span>{{ __('author.publish.is_preorder') }}</span>
                </label>
                <div>
                    <label for="release_at" class="block text-xs font-bold text-navy mb-1">{{ __('author.publish.release_at') }}</label>
                    <input id="release_at" type="datetime-local" name="release_at" value="{{ old('release_at', $book?->release_at?->format('Y-m-d\TH:i')) }}" class="min-h-12 px-3.5 rounded-xl border border-border-warm bg-surface text-sm">
                </div>
            </div>

            <div class="rounded-xl bg-brand-soft/40 border border-brand/25 p-4 space-y-2">
                <label class="flex items-start gap-2.5 text-xs sm:text-sm text-navy cursor-pointer">
                    <input type="checkbox" name="accept_author_contract" value="1" @checked(old('accept_author_contract', $book?->author_contract_accepted_at !== null)) class="w-4 h-4 mt-0.5 accent-brand">
                    <span>
                        {{ __('launch.legal.author_contract_label') }}
                        (<a href="{{ url('/'.app()->getLocale().'/legal/terms') }}" target="_blank" class="underline text-brand-deep font-semibold">{{ __('launch.legal.terms_title') }}</a> ·
                        <a href="{{ url('/'.app()->getLocale().'/legal/copyright') }}" target="_blank" class="underline text-brand-deep font-semibold">{{ __('launch.legal.copyright_title') }}</a>)
                    </span>
                </label>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" name="submit_for_review" value="0" class="min-h-12 px-5 rounded-xl border border-brand text-brand-deep bg-paper text-sm font-semibold cursor-pointer">
                    {{ __('author.publish.save_draft_btn') }}
                </button>
                <button type="submit" name="submit_for_review" value="1" class="min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shadow-sm cursor-pointer">
                    {{ __('author.publish.submit_review_btn') }}
                </button>
            </div>
        </form>

        {{-- Direct-to-R2 Presigned PUT Uploader (Step 2 once draft book exists; clear Step 1->2 guide on create) --}}
        @if (! $isEdit)
            <section class="rounded-2xl bg-paper-alt border border-border-warm p-5 space-y-2">
                <p class="text-xs font-bold uppercase text-brand-deep">Step 1 of 2 — Metadata &amp; Pricing → Step 2 — Cover &amp; Book Files (Direct to R2)</p>
                <p class="text-xs sm:text-sm text-navy/80">
                    Save your book draft above first. You will be taken directly to the <strong>Direct-to-R2 Upload</strong> panel on the next screen to attach your Cover image, EPUB/PDF manuscript, or per-chapter Audiobook MP3/M4A files (large files upload straight to Cloudflare R2 without passing through PHP).
                </p>
            </section>
        @else
            <section id="r2-uploads" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('author.publish.upload_section') }}</h2>
                        <p class="text-xs sm:text-sm text-navy/80 mt-1">{{ __('author.publish.upload_note') }}</p>
                    </div>
                    <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" target="_blank" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-paper hover:bg-surface-muted text-xs font-semibold text-brand-deep">
                        {{ app()->getLocale() === 'bn' ? 'রিডারে প্রিভিউ দেখুন ↗' : 'Preview in Reader ↗' }}
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="presign-asset-type" class="sr-only">Asset Type</label>
                        <select id="presign-asset-type" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                            <option value="epub">EPUB Manuscript (.epub)</option>
                            <option value="pdf">Fixed-Layout PDF (.pdf)</option>
                            <option value="cover">Book Cover (.jpg/.png/.webp)</option>
                            <option value="audio">Audiobook Chapter (.mp3/.m4a)</option>
                        </select>
                    </div>
                    <input id="presign-chapter-num" type="number" min="1" placeholder="Chapter # (for audio)" aria-label="Chapter number for audio" class="min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm">
                    <input id="presign-file-input" type="file" aria-label="Choose manuscript or cover file" class="min-h-12 px-3 py-2.5 rounded-xl border border-border-warm bg-paper text-xs">
                </div>

                <button type="button" id="btn-presign-upload" data-book-id="{{ $book->id }}" class="min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                    {{ __('author.publish.upload_btn') }}
                </button>
                <p id="presign-status" class="text-xs font-semibold text-brand-deep"></p>
            </section>

            <script>
                document.getElementById('btn-presign-upload')?.addEventListener('click', async (ev) => {
                    const bookId = ev.currentTarget.getAttribute('data-book-id');
                    const assetType = document.getElementById('presign-asset-type').value;
                    const chapterNum = document.getElementById('presign-chapter-num').value;
                    const file = document.getElementById('presign-file-input').files?.[0];
                    const statusEl = document.getElementById('presign-status');
                    if (!file) { statusEl.textContent = 'Select a file first.'; return; }

                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    statusEl.textContent = 'Requesting 15-minute presigned R2 PUT URL...';
                    const presignRes = await fetch(`/api/v1/author/books/${bookId}/presign-upload`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            asset_type: assetType,
                            filename: file.name,
                            mime_type: file.type || 'application/octet-stream',
                            size_bytes: file.size,
                            chapter_number: chapterNum ? Number(chapterNum) : null,
                        }),
                    });
                    if (!presignRes.ok) {
                        try {
                            const errJson = await presignRes.json();
                            const firstErr = errJson.errors ? Object.values(errJson.errors).flat()[0] : null;
                            statusEl.textContent = firstErr || errJson.message || `Presign failed (${presignRes.status}).`;
                        } catch {
                            statusEl.textContent = `Presign failed (${presignRes.status}).`;
                        }
                        return;
                    }
                    const presign = await presignRes.json();

                    statusEl.textContent = 'Uploading straight to R2 via PUT...';
                    const putRes = await fetch(presign.upload_url, {
                        method: 'PUT',
                        headers: presign.headers || {},
                        body: file,
                    });
                    if (!putRes.ok) { statusEl.textContent = 'Direct PUT upload failed.'; return; }

                    const confirmRes = await fetch(`/api/v1/author/books/${bookId}/confirm-upload`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        credentials: 'same-origin',
                        body: JSON.stringify({ upload_token: presign.upload_token }),
                    });
                    statusEl.textContent = confirmRes.ok ? 'Upload confirmed on private R2 storage!' : 'Confirm failed.';
                });
            </script>
        @endif
    </div>
@endsection
