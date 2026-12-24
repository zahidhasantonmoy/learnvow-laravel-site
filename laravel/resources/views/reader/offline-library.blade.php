@extends('layouts.app', [
    'title' => __('launch.pwa.offline_library_title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="space-y-1">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('launch.pwa.offline_library_title') }}</h1>
            <p class="text-sm text-navy/75">{{ __('launch.pwa.offline_library_sub') }}</p>
        </div>

        {{-- Data-Saver & WiFi-Only Download Controls --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <label class="flex items-start justify-between gap-4 cursor-pointer">
                <div>
                    <p class="font-semibold text-sm text-brand-deep">{{ __('launch.pwa.data_saver_label') }}</p>
                    <p class="text-xs text-navy/75">{{ __('launch.pwa.data_saver_desc') }}</p>
                </div>
                <input id="toggle-data-saver" type="checkbox" class="w-5 h-5 mt-1 accent-brand">
            </label>

            <label class="flex items-start justify-between gap-4 pt-4 border-t border-border-warm cursor-pointer">
                <div>
                    <p class="font-semibold text-sm text-brand-deep">{{ __('launch.pwa.wifi_only_label') }}</p>
                    <p class="text-xs text-navy/75">{{ __('launch.pwa.wifi_only_desc') }}</p>
                </div>
                <input id="toggle-wifi-only" type="checkbox" class="w-5 h-5 mt-1 accent-brand">
            </label>
        </section>

        {{-- Downloaded Chapters Manager (Browser Cache Storage) --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('launch.pwa.offline_library_title') }}</h2>
                    <p id="offline-total-size" class="text-xs text-navy/70">{{ __('launch.pwa.clear_all_btn') }}</p>
                </div>
                <button type="button" id="btn-clear-all-offline" class="min-h-11 px-4 rounded-xl border border-red-200 bg-red-50 text-red-800 text-xs font-semibold cursor-pointer">
                    {{ __('launch.pwa.clear_all_btn') }}
                </button>
            </div>

            <div id="offline-books-list" class="space-y-3 text-sm text-navy/80">
                <p>No offline chapters downloaded in this browser yet.</p>
            </div>
        </section>

        {{-- Entitled Library Quick Links --}}
        @if ($entitledBooks->isNotEmpty())
            <section class="rounded-2xl bg-paper-alt border border-border-warm p-6 space-y-3">
                <h2 class="font-serif text-xl font-bold text-brand-deep">Your Library Books</h2>
                <ul class="divide-y divide-border-warm">
                    @foreach ($entitledBooks as $book)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <span class="font-serif font-semibold text-navy">{{ $book->title ?: $book->title_en }}</span>
                            <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" class="min-h-12 px-4 inline-flex items-center rounded-xl bg-brand text-white text-xs font-semibold shrink-0">
                                Open Reader →
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <script>
        (async function () {
            const CHAPTER_CACHE = 'learnvow-offline-chapters-v1';
            const titlesBySlug = @json($entitledBooks->mapWithKeys(fn ($b) => [$b->slug => ($b->title ?: $b->title_en)])->all());
            const dataSaverEl = document.getElementById('toggle-data-saver');
            const wifiOnlyEl = document.getElementById('toggle-wifi-only');
            const listEl = document.getElementById('offline-books-list');
            const totalSizeEl = document.getElementById('offline-total-size');
            const clearAllBtn = document.getElementById('btn-clear-all-offline');

            dataSaverEl.checked = localStorage.getItem('learnvow_data_saver') === '1';
            wifiOnlyEl.checked = localStorage.getItem('learnvow_wifi_only') === '1';

            dataSaverEl.addEventListener('change', () => {
                localStorage.setItem('learnvow_data_saver', dataSaverEl.checked ? '1' : '0');
            });
            wifiOnlyEl.addEventListener('change', () => {
                localStorage.setItem('learnvow_wifi_only', wifiOnlyEl.checked ? '1' : '0');
            });

            const renderCacheInventory = async () => {
                if (!('caches' in window)) {
                    totalSizeEl.textContent = 'Offline Cache Storage is unsupported in this browser.';
                    return;
                }
                const cache = await caches.open(CHAPTER_CACHE);
                const requests = await cache.keys();
                const byBook = {};
                let totalBytes = 0;

                for (const req of requests) {
                    const match = req.url.match(/\/api\/v1\/books\/([^/]+)\/chapters\//);
                    const slug = match ? decodeURIComponent(match[1]) : 'other';
                    const res = await cache.match(req);
                    const blob = res ? await res.clone().blob() : null;
                    const size = blob ? blob.size : 0;
                    totalBytes += size;
                    byBook[slug] = byBook[slug] || { slug, count: 0, bytes: 0, urls: [] };
                    byBook[slug].count += 1;
                    byBook[slug].bytes += size;
                    byBook[slug].urls.push(req.url);
                }

                totalSizeEl.textContent = `Total cached: ${(totalBytes / 1024).toFixed(1)} KB across ${requests.length} chapters`;
                const items = Object.values(byBook);
                if (items.length === 0) {
                    listEl.innerHTML = '<p class="text-sm text-navy/70">No offline chapters downloaded in this browser yet.</p>';
                    return;
                }

                listEl.innerHTML = '';
                items.forEach((item) => {
                    const row = document.createElement('div');
                    row.className = 'rounded-xl border border-border-warm bg-paper p-4 flex flex-wrap items-center justify-between gap-3';
                    const info = document.createElement('div');
                    const link = document.createElement('a');
                    link.href = `/reader/${encodeURIComponent(item.slug)}`;
                    link.className = 'font-serif font-bold text-brand-deep hover:underline';
                    link.textContent = titlesBySlug[item.slug] || item.slug.replace(/-/g, ' ');
                    const meta = document.createElement('p');
                    meta.className = 'text-xs text-navy/70';
                    meta.textContent = `${item.count} chapters · ${(item.bytes / 1024).toFixed(1)} KB`;
                    info.appendChild(link);
                    info.appendChild(meta);

                    const delBtn = document.createElement('button');
                    delBtn.type = 'button';
                    delBtn.className = 'min-h-12 px-3 rounded-lg border border-red-200 bg-red-50 text-red-800 text-xs font-semibold cursor-pointer';
                    delBtn.textContent = '{{ __('launch.pwa.delete_book_btn') }}';
                    delBtn.addEventListener('click', async () => {
                        for (const u of item.urls) {
                            await cache.delete(u);
                        }
                        await renderCacheInventory();
                    });

                    row.appendChild(info);
                    row.appendChild(delBtn);
                    listEl.appendChild(row);
                });
            };

            clearAllBtn?.addEventListener('click', async () => {
                if ('caches' in window) {
                    await caches.delete(CHAPTER_CACHE);
                    await renderCacheInventory();
                }
            });

            await renderCacheInventory();
        })();
    </script>
@endsection
