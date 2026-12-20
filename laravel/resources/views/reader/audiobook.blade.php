@php
    $locale = app()->getLocale();
    $audioConfig = [
        'bookSlug' => $book->slug,
        'bookTitle' => $book->title,
        'isAuthenticated' => auth()->check(),
        'initialChapterId' => $audioProgress?->chapter_id,
        'initialPositionSeconds' => (int) ($audioProgress?->position_seconds ?? 0),
        'initialPlaybackRate' => (float) ($audioProgress?->playback_rate ?? 1.0),
        'initialListenedSeconds' => (int) ($audioProgress?->listened_seconds ?? 0),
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
    <title>{{ $book->title }} — {{ __('engagement.audiobook.title') }} | {{ __('learnvow.brand') }}</title>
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
    </style>
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col">
    <header class="border-b border-border-warm bg-paper-alt px-4 py-3">
        <div class="max-w-3xl mx-auto flex items-center justify-between gap-3">
            <a href="{{ url('/'.$locale.'/books/'.$book->slug) }}" class="min-h-11 px-3 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">
                ← {{ __('reader.back_to_book') }}
            </a>
            <span id="audio-offline-badge" class="px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">Online</span>
        </div>
    </header>

    <main class="flex-1 max-w-3xl w-full mx-auto px-4 py-8 space-y-6">
        <section class="rounded-3xl bg-brand-deep text-paper p-6 sm:p-8 space-y-5 shadow-md">
            <div class="space-y-1">
                <p class="text-xs uppercase tracking-wider opacity-80">{{ __('engagement.audiobook.title') }}</p>
                <h1 class="font-serif text-2xl sm:text-3xl font-bold">{{ $book->title }}</h1>
                <p class="text-sm opacity-85">{{ $book->author?->pen_name }}</p>
                <p id="audio-now-playing" class="text-xs font-semibold text-amber-300 pt-1">Loading chapters…</p>
            </div>

            <audio id="learnvow-audio-el" controls class="w-full" preload="metadata"></audio>

            {{-- Speed (0.5x - 2.0x) & Sleep Timer Controls --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                <div>
                    <label for="audio-speed-select" class="block text-xs font-bold uppercase opacity-80 mb-1">{{ __('engagement.audiobook.speed_label') }}</label>
                    <select id="audio-speed-select" class="w-full min-h-12 px-3 rounded-xl bg-paper text-navy text-sm font-semibold">
                        <option value="0.5">0.5x</option>
                        <option value="0.75">0.75x</option>
                        <option value="1" selected>1.0x (Normal)</option>
                        <option value="1.25">1.25x</option>
                        <option value="1.5">1.5x</option>
                        <option value="1.75">1.75x</option>
                        <option value="2">2.0x</option>
                    </select>
                </div>

                <div>
                    <label for="audio-sleep-select" class="block text-xs font-bold uppercase opacity-80 mb-1">{{ __('engagement.audiobook.sleep_timer') }}</label>
                    <select id="audio-sleep-select" class="w-full min-h-12 px-3 rounded-xl bg-paper text-navy text-sm font-semibold">
                        <option value="off">{{ __('engagement.audiobook.sleep_off') }}</option>
                        <option value="5">5 min</option>
                        <option value="15">15 min</option>
                        <option value="30">30 min</option>
                        <option value="45">45 min</option>
                        <option value="60">60 min</option>
                        <option value="chapter_end">{{ __('engagement.audiobook.sleep_end_chapter') }}</option>
                    </select>
                    <p id="audio-sleep-status" class="text-xs text-amber-200 mt-1"></p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs opacity-85 border-t border-white/15 pt-3">
                <span id="audio-sync-status">Position sync ready</span>
                <button type="button" id="audio-cache-btn" class="min-h-10 px-3.5 rounded-lg bg-white/15 hover:bg-white/25 font-semibold cursor-pointer">
                    Save Chapter for Offline
                </button>
            </div>
        </section>

        {{-- Chapter List --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-5 space-y-3">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('engagement.audiobook.chapters_heading') }}</h2>
            <ul id="audio-chapter-list" class="space-y-2"></ul>
        </section>
    </main>

    <script id="learnvow-audiobook-config" type="application/json">{!! json_encode($audioConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <script>
        (async function () {
            const cfg = JSON.parse(document.getElementById('learnvow-audiobook-config')?.textContent || '{}');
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
                offlineBadge.textContent = navigator.onLine ? 'Online · Sync Ready' : 'Offline Mode';
            };
            updateOfflineState();
            window.addEventListener('online', updateOfflineState);
            window.addEventListener('offline', updateOfflineState);

            const res = await fetch(`/api/v1/books/${encodeURIComponent(cfg.bookSlug)}/audiobook/chapters`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) {
                nowPlaying.textContent = 'Access required to listen to this audiobook.';
                return;
            }
            const payload = await res.json();
            chapters = payload.chapters || [];

            const selectChapter = (ch, startAt = 0) => {
                if (!ch || !ch.unlocked || !ch.signed_audio_url) return;
                activeChapter = ch;
                nowPlaying.textContent = `Chapter ${ch.chapter_number}: ${ch.title}`;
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
                    btn.className = 'w-full text-left min-h-12 px-4 py-2.5 rounded-xl border border-border-warm flex items-center justify-between gap-2 cursor-pointer ' +
                        (activeChapter && activeChapter.id === ch.id ? 'bg-brand-soft border-brand font-bold' : 'bg-paper hover:bg-surface-muted');
                    const titleSpan = document.createElement('span');
                    titleSpan.textContent = `${ch.chapter_number}. ${ch.title}`;
                    const metaSpan = document.createElement('span');
                    metaSpan.className = 'text-xs';
                    metaSpan.textContent = ch.unlocked ? `${Math.max(1, Math.round((ch.audio_duration_seconds || 60) / 60))} min` : '🔒 Locked';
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
                    sleepStatus.textContent = 'Will pause automatically at end of chapter.';
                } else {
                    const mins = Number(val);
                    sleepStatus.textContent = `Sleep timer active: ${mins} min`;
                    sleepTimerId = setTimeout(() => {
                        audioEl.pause();
                        sleepStatus.textContent = 'Sleep timer paused playback.';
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
                    if (r.ok) syncStatus.textContent = 'Position synced';
                } catch {
                    syncStatus.textContent = 'Offline — will sync when connected';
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
                    sleepStatus.textContent = 'Paused at end of chapter.';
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
                    offlineBadge.textContent = 'Saved for Offline';
                }
            });

            const startChapter = chapters.find((c) => c.id === cfg.initialChapterId) || chapters.find((c) => c.unlocked && c.signed_audio_url);
            if (startChapter) {
                selectChapter(startChapter, Number(cfg.initialPositionSeconds || 0));
            } else {
                renderChapters();
                nowPlaying.textContent = 'No audio tracks available yet.';
            }
        })();
    </script>
</body>
</html>
