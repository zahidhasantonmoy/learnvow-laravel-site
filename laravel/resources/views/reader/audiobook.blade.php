@php
    $locale = app()->getLocale() === 'bn' ? 'bn' : 'en';
    $bookTitle = $locale === 'bn' ? $book->title : ($book->title_en ?: $book->title);
    $authorName = $locale === 'bn'
        ? ($book->author?->pen_name ?? '')
        : ($book->author?->pen_name_en ?: ($book->author?->pen_name ?? ''));
    $audioConfig = [
        'locale' => $locale,
        'bookSlug' => $book->slug,
        'bookTitle' => $bookTitle,
        'isAuthenticated' => auth()->check(),
        'initialChapterId' => $audioProgress?->chapter_id,
        'initialPositionSeconds' => (int) ($audioProgress?->position_seconds ?? 0),
        'initialPlaybackRate' => (float) ($audioProgress?->playback_rate ?? 1.0),
        'initialListenedSeconds' => (int) ($audioProgress?->listened_seconds ?? 0),
        'i18n' => [
            'onlineReady' => $locale === 'bn' ? 'অনলাইন · সিঙ্ক প্রস্তুত' : 'Online · Sync Ready',
            'offlineMode' => $locale === 'bn' ? 'অফলাইন মোড' : 'Offline Mode',
            'savedOffline' => $locale === 'bn' ? 'অফলাইনের জন্য সংরক্ষিত' : 'Saved for Offline',
            'accessRequired' => $locale === 'bn' ? 'এই অডিওবুকটি শোনার জন্য লগইন বা অ্যাক্সেস প্রয়োজন।' : 'Access required to listen to this audiobook.',
            'noAudioTracks' => $locale === 'bn' ? 'এই বইয়ের অডিও ফাইল এখনো যুক্ত হয়নি।' : 'Audio tracks are not available yet for this edition.',
            'previewUnavailable' => $locale === 'bn' ? 'অধ্যায়ের তালিকা নিচে আছে; স্ট্রিমিং অডিও এখনো আপলোড হয়নি।' : 'Chapter list is below; streaming audio has not been uploaded yet.',
            'chapterPrefix' => $locale === 'bn' ? 'অধ্যায়' : 'Chapter',
            'minLabel' => $locale === 'bn' ? 'মিনিট' : 'min',
            'lockedLabel' => $locale === 'bn' ? 'লকড' : 'Locked',
            'sleepEndMsg' => $locale === 'bn' ? 'অধ্যায় শেষে স্বয়ংক্রিয়ভাবে থেমে যাবে।' : 'Will pause automatically at end of chapter.',
            'sleepActiveMsg' => $locale === 'bn' ? 'স্লিপ টাইমার চালু: ' : 'Sleep timer active: ',
            'sleepPausedMsg' => $locale === 'bn' ? 'স্লিপ টাইমারের কারণে প্লেব্যাক থামানো হয়েছে।' : 'Sleep timer paused playback.',
            'sleepEndedMsg' => $locale === 'bn' ? 'অধ্যায় শেষে থামানো হয়েছে।' : 'Paused at end of chapter.',
            'syncedMsg' => $locale === 'bn' ? 'অগ্রগতি সিঙ্ক হয়েছে' : 'Position synced',
            'offlineSyncMsg' => $locale === 'bn' ? 'অফলাইন — সংযোগ পেলে সিঙ্ক হবে' : 'Offline — will sync when connected',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F5C73">
    <title>{{ $bookTitle }} — {{ __('engagement.audiobook.title') }} | {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --color-brand: #0F5C73;
            --color-brand-deep: #0B4759;
            --color-brand-soft: #E6F3F7;
            --color-paper: #F6F8FA;
            --color-paper-alt: #EDF2F6;
            --color-surface: #FFFFFF;
            --color-navy: #111827;
            --color-border-warm: #DCE4EC;
        }
        html, body, .bg-paper { background-color: #F6F8FA !important; color: #111827; }
        .bg-paper-alt { background-color: #EDF2F6 !important; }
        .bg-surface { background-color: #FFFFFF !important; }
        .border-border-warm { border-color: #DCE4EC !important; }
        .bg-brand { background-color: #0F5C73 !important; }
        .bg-brand-deep { background-color: #0B4759 !important; }
        .bg-brand-soft { background-color: #E6F3F7 !important; }
        .text-brand { color: #0F5C73 !important; }
        .text-brand-deep { color: #0B4759 !important; }
        .audio-card-grid { display: grid; grid-template-columns: 1fr; gap: 1.5rem; align-items: center; }
        @media (min-width: 768px) {
            .audio-card-grid { grid-template-columns: 220px 1fr; gap: 2rem; }
        }
    </style>
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col">
    <header class="border-b border-border-warm bg-surface/95 backdrop-blur px-4 py-3">
        <div class="max-w-4xl mx-auto flex items-center justify-between gap-3">
            <a href="{{ url('/'.$locale.'/books/'.$book->slug) }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl border border-border-warm bg-surface hover:bg-paper-alt text-xs font-semibold text-navy transition">
                ← {{ __('reader.back_to_book') }}
            </a>
            <span id="audio-offline-badge" class="px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">
                {{ $locale === 'bn' ? 'অনলাইন' : 'Online' }}
            </span>
        </div>
    </header>

    <main class="flex-1 max-w-4xl w-full mx-auto px-4 py-8 space-y-6">
        <section class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 shadow-sm audio-card-grid">
            <div>
                <div class="aspect-[2/3] w-full max-w-[220px] mx-auto rounded-xl overflow-hidden bg-gradient-to-br from-[#0B4759] to-[#0F5C73] text-white p-5 flex flex-col justify-between shadow-sm">
                    <span class="text-[10px] font-semibold uppercase tracking-wider opacity-85">
                        {{ $locale === 'bn' ? 'অডিও সংস্করণ' : 'Audiobook' }}
                    </span>
                    <p class="font-serif text-lg font-bold leading-snug">{{ $bookTitle }}</p>
                    <p class="text-xs border-t border-white/20 pt-2 opacity-90 truncate">{{ $authorName }}</p>
                </div>
            </div>

            <div class="space-y-5 min-w-0">
                <div class="space-y-1.5">
                    <span class="inline-flex px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">
                        {{ __('engagement.audiobook.title') }}
                    </span>
                    <h1 class="font-serif text-2xl sm:text-3xl font-bold text-brand-deep">{{ $bookTitle }}</h1>
                    @if ($authorName)
                        <p class="text-sm text-navy/75">{{ $authorName }}</p>
                    @endif
                    <p id="audio-now-playing" class="text-sm font-semibold text-brand pt-1">
                        {{ $locale === 'bn' ? 'অধ্যায় লোড হচ্ছে…' : 'Loading chapters…' }}
                    </p>
                </div>

                <audio id="learnvow-audio-el" controls class="w-full" preload="metadata"></audio>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div>
                        <label for="audio-speed-select" class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('engagement.audiobook.speed_label') }}</label>
                        <select id="audio-speed-select" class="w-full min-h-12 px-3 rounded-xl bg-paper border border-border-warm text-navy text-sm font-semibold">
                            <option value="0.5">{{ \App\Support\BnNumeral::convert('0.5') }}×</option>
                            <option value="0.75">{{ \App\Support\BnNumeral::convert('0.75') }}×</option>
                            <option value="1" selected>{{ \App\Support\BnNumeral::convert('1.0') }}× ({{ $locale === 'bn' ? 'স্বাভাবিক' : 'Normal' }})</option>
                            <option value="1.25">{{ \App\Support\BnNumeral::convert('1.25') }}×</option>
                            <option value="1.5">{{ \App\Support\BnNumeral::convert('1.5') }}×</option>
                            <option value="1.75">{{ \App\Support\BnNumeral::convert('1.75') }}×</option>
                            <option value="2">{{ \App\Support\BnNumeral::convert('2.0') }}×</option>
                        </select>
                    </div>

                    <div>
                        <label for="audio-sleep-select" class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('engagement.audiobook.sleep_timer') }}</label>
                        <select id="audio-sleep-select" class="w-full min-h-12 px-3 rounded-xl bg-paper border border-border-warm text-navy text-sm font-semibold">
                            <option value="off">{{ __('engagement.audiobook.sleep_off') }}</option>
                            <option value="5">{{ \App\Support\BnNumeral::convert('5') }} {{ $locale === 'bn' ? 'মিনিট' : 'min' }}</option>
                            <option value="15">{{ \App\Support\BnNumeral::convert('15') }} {{ $locale === 'bn' ? 'মিনিট' : 'min' }}</option>
                            <option value="30">{{ \App\Support\BnNumeral::convert('30') }} {{ $locale === 'bn' ? 'মিনিট' : 'min' }}</option>
                            <option value="45">{{ \App\Support\BnNumeral::convert('45') }} {{ $locale === 'bn' ? 'মিনিট' : 'min' }}</option>
                            <option value="60">{{ \App\Support\BnNumeral::convert('60') }} {{ $locale === 'bn' ? 'মিনিট' : 'min' }}</option>
                            <option value="chapter_end">{{ __('engagement.audiobook.sleep_end_chapter') }}</option>
                        </select>
                        <p id="audio-sleep-status" class="text-xs text-brand-deep font-medium mt-1"></p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-navy/75 border-t border-border-warm pt-4">
                    <span id="audio-sync-status">{{ $locale === 'bn' ? 'অগ্রগতি সিঙ্ক প্রস্তুত' : 'Position sync ready' }}</span>
                    <button type="button" id="audio-cache-btn" class="min-h-11 px-4 rounded-full border border-border-warm bg-paper-alt hover:bg-brand-soft text-brand-deep font-semibold cursor-pointer transition">
                        {{ $locale === 'bn' ? 'অফলাইনের জন্য সংরক্ষণ করুন' : 'Save Chapter for Offline' }}
                    </button>
                </div>
            </div>
        </section>

        <section class="rounded-2xl bg-surface border border-border-warm p-5 sm:p-6 space-y-3 shadow-sm">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('engagement.audiobook.chapters_heading') }}</h2>
            <ul id="audio-chapter-list" class="space-y-2"></ul>
        </section>
    </main>

    <script id="learnvow-audiobook-config" type="application/json">{!! json_encode($audioConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script>
        (async function () {
            const cfg = JSON.parse(document.getElementById('learnvow-audiobook-config')?.textContent || '{}');
            const t = cfg.i18n || {};
            const isBn = cfg.locale === 'bn';
            const bnDigits = (val) => isBn ? String(val).replace(/\d/g, (d) => '০১২৩৪৫৬৭৮৯'[d]) : String(val);

            const audioEl = document.getElementById('learnvow-audio-el');
            const speedSel = document.getElementById('audio-speed-select');
            const sleepSel = document.getElementById('audio-sleep-select');
            const sleepStatus = document.getElementById('audio-sleep-status');
            const nowPlaying = document.getElementById('audio-now-playing');
            const listEl = document.getElementById('audio-chapter-list');
            const syncStatus = document.getElementById('audio-sync-status');
            const offlineBadge = document.getElementById('audio-offline-badge');
            const cacheBtn = document.getElementById('audio-cache-btn');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const AUDIO_CACHE = 'learnvow-offline-audio-v1';
            let chapters = [];
            let activeChapter = null;
            let sleepTimerId = null;
            let sleepStopAtChapterEnd = false;
            let listenedSeconds = Number(cfg.initialListenedSeconds || 0);
            let lastSyncAt = 0;

            const updateOfflineState = () => {
                if (!offlineBadge) return;
                offlineBadge.textContent = navigator.onLine ? t.onlineReady : t.offlineMode;
            };
            updateOfflineState();
            window.addEventListener('online', updateOfflineState);
            window.addEventListener('offline', updateOfflineState);

            const res = await fetch(`/api/v1/books/${encodeURIComponent(cfg.bookSlug)}/audiobook/chapters`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) {
                nowPlaying.textContent = t.accessRequired;
                return;
            }
            const payload = await res.json();
            chapters = payload.chapters || [];

            const selectChapter = (ch, startAt = 0) => {
                if (!ch || !ch.unlocked || !ch.signed_audio_url) return;
                activeChapter = ch;
                nowPlaying.textContent = `${t.chapterPrefix} ${bnDigits(ch.chapter_number)}: ${ch.title}`;
                audioEl.src = ch.signed_audio_url;
                audioEl.playbackRate = Number(speedSel.value || 1);
                audioEl.addEventListener('loadedmetadata', () => {
                    if (startAt > 0 && startAt < (audioEl.duration || startAt + 1)) {
                        audioEl.currentTime = startAt;
                    }
                }, { once: true });
                renderChapters();
            };

            const renderChapters = () => {
                listEl.innerHTML = '';
                chapters.forEach((ch) => {
                    const li = document.createElement('li');
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left min-h-12 px-4 py-2.5 rounded-xl border border-border-warm flex items-center justify-between gap-2 transition ' +
                        (activeChapter && activeChapter.id === ch.id ? 'bg-brand-soft border-brand font-bold text-brand-deep' : 'bg-paper hover:bg-paper-alt text-navy') +
                        ((!ch.unlocked || !ch.signed_audio_url) ? ' opacity-70 cursor-not-allowed' : ' cursor-pointer');
                    const titleSpan = document.createElement('span');
                    titleSpan.textContent = `${bnDigits(ch.chapter_number)}. ${ch.title}`;
                    const metaSpan = document.createElement('span');
                    metaSpan.className = 'text-xs shrink-0 text-navy/70';
                    const mins = Math.max(1, Math.round((ch.audio_duration_seconds || 60) / 60));
                    metaSpan.textContent = ch.unlocked ? `${bnDigits(mins)} ${t.minLabel}` : t.lockedLabel;
                    btn.appendChild(titleSpan);
                    btn.appendChild(metaSpan);
                    btn.disabled = !ch.unlocked || !ch.signed_audio_url;
                    btn.addEventListener('click', () => {
                        selectChapter(ch, 0);
                        audioEl.play().catch(() => {});
                    });
                    li.appendChild(btn);
                    listEl.appendChild(li);
                });
            };

            speedSel.value = String(cfg.initialPlaybackRate || 1);
            speedSel.addEventListener('change', () => {
                audioEl.playbackRate = Number(speedSel.value || 1);
                syncPosition(true);
            });

            sleepSel.addEventListener('change', () => {
                if (sleepTimerId) {
                    clearTimeout(sleepTimerId);
                    sleepTimerId = null;
                }
                sleepStopAtChapterEnd = false;
                const val = sleepSel.value;
                if (val === 'off') {
                    sleepStatus.textContent = '';
                } else if (val === 'chapter_end') {
                    sleepStopAtChapterEnd = true;
                    sleepStatus.textContent = t.sleepEndMsg;
                } else {
                    const mins = Number(val);
                    sleepStatus.textContent = `${t.sleepActiveMsg}${bnDigits(mins)} ${t.minLabel}`;
                    sleepTimerId = setTimeout(() => {
                        audioEl.pause();
                        sleepStatus.textContent = t.sleepPausedMsg;
                    }, mins * 60 * 1000);
                }
            });

            const syncPosition = async (force = false) => {
                if (!cfg.isAuthenticated || !activeChapter) return;
                const now = Date.now();
                if (!force && now - lastSyncAt < 10000) return;
                lastSyncAt = now;
                try {
                    const r = await fetch('/api/v1/audiobook-progress', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            Accept: 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            book_slug: cfg.bookSlug,
                            chapter_id: activeChapter.id,
                            position_seconds: Math.floor(audioEl.currentTime || 0),
                            duration_seconds: Math.floor(audioEl.duration || activeChapter.audio_duration_seconds || 0),
                            playback_rate: Number(audioEl.playbackRate || 1),
                            listened_seconds: listenedSeconds,
                        }),
                    });
                    if (r.ok) syncStatus.textContent = t.syncedMsg;
                } catch {
                    syncStatus.textContent = t.offlineSyncMsg;
                }
            };

            setInterval(() => {
                if (!audioEl.paused) {
                    listenedSeconds += 1;
                }
            }, 1000);

            audioEl.addEventListener('timeupdate', () => syncPosition(false));
            audioEl.addEventListener('pause', () => syncPosition(true));
            audioEl.addEventListener('ended', () => {
                syncPosition(true);
                if (sleepStopAtChapterEnd) {
                    sleepStatus.textContent = t.sleepEndedMsg;
                    return;
                }
                const idx = chapters.findIndex((c) => activeChapter && c.id === activeChapter.id);
                if (idx >= 0 && chapters[idx + 1] && chapters[idx + 1].unlocked) {
                    selectChapter(chapters[idx + 1], 0);
                    audioEl.play().catch(() => {});
                }
            });

            cacheBtn?.addEventListener('click', async () => {
                if (!('caches' in window) || !activeChapter?.signed_audio_url) return;
                const cache = await caches.open(AUDIO_CACHE);
                const r = await fetch(activeChapter.signed_audio_url, { credentials: 'same-origin' });
                if (r.ok) {
                    await cache.put(activeChapter.signed_audio_url, r);
                    offlineBadge.textContent = t.savedOffline;
                }
            });

            const startChapter = chapters.find((c) => c.id === cfg.initialChapterId) || chapters.find((c) => c.unlocked && c.signed_audio_url);
            if (startChapter) {
                selectChapter(startChapter, Number(cfg.initialPositionSeconds || 0));
            } else {
                renderChapters();
                nowPlaying.textContent = chapters.length > 0 ? t.previewUnavailable : t.noAudioTracks;
                if (cacheBtn) cacheBtn.disabled = true;
            }
        })();
    </script>
</body>
</html>
