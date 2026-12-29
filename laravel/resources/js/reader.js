import DOMPurify from 'dompurify';

// Remap deprecated `unload` listeners (used internally by epubjs) to `pagehide` to prevent Permissions-Policy console errors.
if (typeof window !== 'undefined' && typeof EventTarget !== 'undefined') {
    const origAddEventListener = EventTarget.prototype.addEventListener;
    EventTarget.prototype.addEventListener = function (type, listener, options) {
        if (type === 'unload') {
            return origAddEventListener.call(this, 'pagehide', listener, options);
        }
        return origAddEventListener.call(this, type, listener, options);
    };
}

// Reader engines are code-split: a book downloads only the engine it actually needs.
// epub.js + JSZip (reflowable EPUB) and pdf.js + its worker (fixed-layout PDF) are each
// several hundred KB, and loading both on every reader page was the dominant cost of the
// reader's LCP. Each loader memoises its promise so repeat calls share a single fetch.
const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

function toBnDigits(value) {
    return String(value ?? '').replace(/[0-9]/g, (d) => BN_DIGITS[Number(d)]);
}

function formatReaderNumber(value, language) {
    return language === 'bn' ? toBnDigits(String(value)) : String(value);
}

let epubEnginePromise = null;
let pdfEnginePromise = null;

function loadEpubEngine() {
    if (!epubEnginePromise) {
        epubEnginePromise = Promise.all([import('epubjs'), import('jszip')]).then(
            ([epubModule, zipModule]) => ({
                ePub: epubModule.default ?? epubModule,
                JSZip: zipModule.default ?? zipModule,
            })
        );
    }

    return epubEnginePromise;
}

function loadPdfEngine() {
    if (!pdfEnginePromise) {
        pdfEnginePromise = Promise.all([
            import('pdfjs-dist'),
            import('pdfjs-dist/build/pdf.worker.min.mjs?url'),
        ]).then(([pdfjsLib, workerModule]) => {
            pdfjsLib.GlobalWorkerOptions.workerSrc = workerModule.default ?? workerModule;

            return pdfjsLib;
        });
    }

    return pdfEnginePromise;
}

const SETTINGS_KEY = 'learnvow_reader_settings_v1';
const OFFLINE_QUEUE_KEY = 'learnvow_progress_queue_v1';
const CHAPTER_CACHE_NAME = 'learnvow-offline-chapters-v1';

const THEMES = {
    paper: { bg: '#FDF8EE', fg: '#14304A', panel: '#FAF5EA', border: '#E5DEC9' },
    sepia: { bg: '#F4ECD8', fg: '#3B2F23', panel: '#ECE1C7', border: '#D7C7A5' },
    night: { bg: '#111820', fg: '#E5E7EB', panel: '#18222D', border: '#2A3948' },
    white: { bg: '#F6F8FA', fg: '#111827', panel: '#FFFFFF', border: '#DCE4EC' },
};

const FONT_SIZES = [15, 17, 19, 22, 25];
const MARGINS = { compact: 14, comfortable: 28, wide: 52 };

const FONT_STACKS = {
    'Noto Serif Bengali': "'Noto Serif Bengali', 'Literata', Georgia, serif",
    'Hind Siliguri': "'Hind Siliguri', 'Noto Sans Bengali', sans-serif",
    'Noto Sans Bengali': "'Noto Sans Bengali', 'Hind Siliguri', sans-serif",
    Literata: "'Literata', 'Noto Serif Bengali', Georgia, serif",
};

function readSettings() {
    try {
        const saved = JSON.parse(localStorage.getItem(SETTINGS_KEY) || '{}');
        return {
            mode: saved.mode === 'scroll' ? 'scroll' : 'paginated',
            theme: THEMES[saved.theme] ? saved.theme : 'white',
            fontFamily: FONT_STACKS[saved.fontFamily] ? saved.fontFamily : 'Noto Serif Bengali',
            sizeStep: Math.min(5, Math.max(1, Number(saved.sizeStep || 3))),
            lineHeight: Number(saved.lineHeight || 1.8),
            margin: MARGINS[saved.margin] ? saved.margin : 'comfortable',
            brightness: Math.min(100, Math.max(60, Number(saved.brightness || 100))),
        };
    } catch {
        return {
            mode: 'paginated',
            theme: 'white',
            fontFamily: 'Noto Serif Bengali',
            sizeStep: 3,
            lineHeight: 1.8,
            margin: 'comfortable',
            brightness: 100,
        };
    }
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function saveSettings(settings) {
    try {
        localStorage.setItem(SETTINGS_KEY, JSON.stringify(settings));
    } catch {
        // Ignore storage quota errors
    }
}

async function buildVirtualEpubBlob(bookTitle, chapterTitle, chapterHtml, language = 'bn') {
    const { JSZip } = await loadEpubEngine();
    const zip = new JSZip();
    zip.file('mimetype', 'application/epub+zip', { compression: 'STORE' });
    zip.file(
        'META-INF/container.xml',
        `<?xml version="1.0" encoding="UTF-8"?>
<container version="1.0" xmlns="urn:oasis:names:tc:opendocument:xmlns:container">
  <rootfiles>
    <rootfile full-path="OEBPS/content.opf" media-type="application/oebps-package+xml"/>
  </rootfiles>
</container>`
    );

    const safeTitle = (chapterTitle || bookTitle || 'Chapter').replace(/[<>&"]/g, '');
    const safeBook = (bookTitle || 'LearnVow').replace(/[<>&"]/g, '');

    zip.file(
        'OEBPS/content.opf',
        `<?xml version="1.0" encoding="UTF-8"?>
<package xmlns="http://www.idpf.org/2007/opf" unique-identifier="bookid" version="3.0">
  <metadata xmlns:dc="http://purl.org/dc/elements/1.1/">
    <dc:identifier id="bookid">learnvow-stream</dc:identifier>
    <dc:title>${safeBook}</dc:title>
    <dc:language>${language}</dc:language>
  </metadata>
  <manifest>
    <item id="ch1" href="chapter.xhtml" media-type="application/xhtml+xml"/>
  </manifest>
  <spine>
    <itemref idref="ch1"/>
  </spine>
</package>`
    );

    const origin = window.location.origin;
    zip.file(
        'OEBPS/chapter.xhtml',
        `<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="${language}">
<head>
  <meta charset="utf-8"/>
  <title>${safeTitle}</title>
  <style>
    @font-face { font-family: 'Noto Serif Bengali'; src: url('${origin}/fonts/noto-serif-bengali-bengali-400-normal.woff2') format('woff2'); font-display: swap; }
    @font-face { font-family: 'Hind Siliguri'; src: url('${origin}/fonts/hind-siliguri-bengali-400-normal.woff2') format('woff2'); font-display: swap; }
    @font-face { font-family: 'Noto Sans Bengali'; src: url('${origin}/fonts/noto-sans-bengali-bengali-400-normal.woff2') format('woff2'); font-display: swap; }
    @font-face { font-family: 'Literata'; src: url('${origin}/fonts/literata-latin-400-normal.woff2') format('woff2'); font-display: swap; }
    body { margin: 0; line-height: 1.8; word-break: break-word; }
    h1, h2, h3 { line-height: 1.35; margin-bottom: 0.75em; }
    p { margin: 0 0 1em 0; }
  </style>
</head>
<body>${chapterHtml}</body>
</html>`
    );

    return zip.generateAsync({ type: 'arraybuffer' });
}

class LearnVowReader {
    constructor(config) {
        this.config = config;
        this.settings = readSettings();
        const firstTocChapter = Array.isArray(config.chapters) && config.chapters.length > 0
            ? Number(config.chapters[0].chapter_number || 1)
            : 1;
        this.currentChapterNumber = Number(config.initialChapterNumber || firstTocChapter);
        this.currentChapter = null;
        this.currentCfi = config.initialCfi || null;
        this.bookInstance = null;
        this.rendition = null;
        this.readingSeconds = Number(config.initialReadingSeconds || 0);
        this.lastSyncedAt = 0;
        this.pressTimer = null;

        this.viewerEl = document.getElementById('epub-viewer');
        this.fallbackEl = document.getElementById('chapter-fallback');
        this.shellEl = document.getElementById('reader-shell');
        this.chapterTitleEl = document.getElementById('reader-chapter-title');
        this.progressBarEl = document.getElementById('reader-progress-bar');
        this.progressTextEl = document.getElementById('reader-progress-text');
        this.timeLeftEl = document.getElementById('reader-time-left');
        this.syncBadgeEl = document.getElementById('reader-sync-badge');
        this.lockedPanelEl = document.getElementById('reader-locked-panel');
        this.signInPromptEl = document.getElementById('reader-signin-prompt');

        this.pdfDoc = null;
        this.pdfPage = Number(config.initialPdfPage || 1);
        this.pdfTotalPages = Math.max(1, Number(config.totalPages || 1));
        this.pdfScale = null;
        this.pdfFitMode = 'comfortable';
        this.pdfViewMode = 'scroll';
        this.pdfFocusMode = false;
        this.pdfChromePinned = localStorage.getItem('learnvow_pdf_pin') === '1';
        this.pdfChromeAutoHidden = false;
        this.pdfTrimMargins = localStorage.getItem('learnvow_pdf_trim') === '1';
        this.pdfContrastBoost = localStorage.getItem('learnvow_pdf_contrast') === '1';
        this.pdfLastRenderedScale = 1.0;
        this.pdfScrollObserver = null;
        this.pdfRenderedScrollPages = new Set();
        this.pdfRendering = false;
        this.pdfPendingPage = null;
        this.pdfSampleOnly = Boolean(config.sampleMode);
        this.pdfSamplePercent = 10;
        this.pdfViewerEl = document.getElementById('pdf-viewer');
        this.pdfCanvasEl = document.getElementById('pdf-canvas');
        this.pdfCanvasRightEl = document.getElementById('pdf-canvas-right');
        this.pdfSingleStageEl = document.getElementById('pdf-single-stage');
        this.pdfScrollStageEl = document.getElementById('pdf-scroll-stage');
        this.pdfWrapEl = document.getElementById('pdf-canvas-wrap');
        this.pdfPageInputEl = document.getElementById('pdf-page-input');
        this.pdfPageSliderEl = document.getElementById('pdf-page-slider');
        this.pdfPageTotalEl = document.getElementById('pdf-page-total');
        this.pdfZoomLabelEl = document.getElementById('pdf-zoom-label');
        this.pdfStatusMsgEl = document.getElementById('pdf-status-msg');
        this.pdfLoadingBarEl = document.getElementById('pdf-loading-bar');
        this.pdfLoadingTextEl = document.getElementById('pdf-loading-text');
        this.pdfLoadingFillEl = document.getElementById('pdf-loading-fill');
        this.pdfExitFocusBtn = document.getElementById('btn-pdf-exit-focus');
        this.pdfFloatingPillEl = document.getElementById('pdf-floating-pill');
        this.pdfPinBtn = document.getElementById('btn-pdf-pin');
        this.headerEl = document.getElementById('reader-header');
        this.footerEl = document.getElementById('reader-footer');
        this.pdfToolbarEl = document.getElementById('pdf-toolbar');

        this.init();
    }

    async init() {
        this.registerServiceWorker();
        this.applyShellAppearance();
        this.bindControls();
        this.bindPaidProtection();
        this.startReadingTimer();
        this.flushOfflineQueue();
        window.addEventListener('online', () => this.flushOfflineQueue());

        if (this.config.pdfSampleLocked) {
            // Paid fixed-layout PDF with no full entitlement: the server will refuse the file,
            // so show the purchase panel rather than a viewer that can never load. No reader
            // engine is downloaded at all in this case.
            this.showLockedPanel();
        } else if (this.config.isFixedLayout && this.pdfViewerEl) {
            await this.initPdfReader();
        } else {
            // Start the EPUB engine download alongside the first chapter fetch rather than
            // after it, so splitting the bundle costs no extra round trip.
            loadEpubEngine();
            await this.loadChapter(this.currentChapterNumber);
        }
    }

    async initPdfReader() {
        if (this.viewerEl) this.viewerEl.classList.add('hidden');
        if (this.fallbackEl) this.fallbackEl.classList.add('hidden');
        if (this.pdfViewerEl) this.pdfViewerEl.classList.remove('hidden');
        if (this.pdfStatusMsgEl) {
            this.pdfStatusMsgEl.classList.add('hidden');
            this.pdfStatusMsgEl.textContent = '';
        }

        try {
            // Downloads pdf.js and its worker in parallel with the PDF file request below.
            const pdfEngine = loadPdfEngine();
            let docSource = null;
            let meta = {};
            const offlineKey = `/offline-pdf/${encodeURIComponent(this.config.bookSlug)}`;
            if (!navigator.onLine && 'caches' in window) {
                const cached = await caches.match(offlineKey);
                if (cached) {
                    const buf = await cached.arrayBuffer();
                    docSource = { data: new Uint8Array(buf), wasmUrl: `${window.location.origin}/build/pdfjs/wasm/` };
                }
            }

            if (!docSource) {
                const res = await fetch(`/api/v1/books/${encodeURIComponent(this.config.bookSlug)}/pdf`, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (res.status === 403) {
                    if (this.lockedPanelEl) this.lockedPanelEl.classList.remove('hidden');
                    return;
                }
                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}`);
                }

                const json = await res.json();
                meta = json?.data || {};
                if (!meta.pdf_url) {
                    throw new Error('Missing PDF URL');
                }
                this.pdfCachedUrl = meta.pdf_url;
                docSource = {
                    url: meta.pdf_url,
                    withCredentials: true,
                    disableAutoFetch: true,
                    disableStream: false,
                    rangeChunkSize: 262144,
                    wasmUrl: `${window.location.origin}/build/pdfjs/wasm/`,
                };
            }

            this.pdfSampleOnly = Boolean(meta.sample_only || this.config.sampleMode);
            this.pdfSamplePercent = Math.max(5, Math.min(100, Number(meta.sample_percent || 10)));
            this.currentChapter = {
                title: this.config.bookTitle || 'PDF',
                chapter_number: 1,
                estimated_minutes: 1,
            };

            const pdfjsLib = await pdfEngine;
            const loadingTask = pdfjsLib.getDocument(docSource);

            let firstPageDone = false;
            loadingTask.onProgress = ({ loaded, total }) => {
                if (firstPageDone) return;
                if (this.pdfLoadingBarEl) this.pdfLoadingBarEl.classList.remove('hidden');
                if (total > 0) {
                    const pct = Math.min(99, Math.round((loaded / total) * 100));
                    if (this.pdfLoadingFillEl) this.pdfLoadingFillEl.style.width = `${Math.max(8, pct)}%`;
                    if (this.pdfLoadingTextEl) this.pdfLoadingTextEl.textContent = `Loading PDF… ${pct}%`;
                } else if (loaded > 0 && this.pdfLoadingTextEl) {
                    const mb = (loaded / (1024 * 1024)).toFixed(1);
                    this.pdfLoadingTextEl.textContent = `Loading PDF… ${mb} MB`;
                }
            };

            this.pdfDoc = await loadingTask.promise;
            this.pdfTotalPages = Math.max(1, Number(this.pdfDoc.numPages || meta.page_count || 1));

            if (this.pdfPageTotalEl) {
                this.pdfPageTotalEl.textContent = `/ ${formatReaderNumber(this.pdfTotalPages, this.config.language)}`;
            }
            if (this.pdfPageInputEl) {
                this.pdfPageInputEl.max = String(this.pdfTotalPages);
            }
            if (this.pdfPageSliderEl) {
                this.pdfPageSliderEl.max = String(this.pdfTotalPages);
            }

            const startPage = Math.max(1, Math.min(this.pdfTotalPages, this.pdfPage));
            this.syncPdfPinButton();
            this.syncPdfComfortButtons();
            this.updatePdfToolbarActiveButtons();
            if (this.pdfViewMode === 'scroll') {
                this.pdfPage = startPage;
                await this.initPdfScrollStage();
            } else {
                await this.renderPdfPage(startPage);
            }
            firstPageDone = true;
            if (this.pdfLoadingBarEl) this.pdfLoadingBarEl.classList.add('hidden');
        } catch (err) {
            if (this.pdfLoadingBarEl) this.pdfLoadingBarEl.classList.add('hidden');
            if (this.pdfStatusMsgEl) {
                this.pdfStatusMsgEl.textContent = 'Unable to load PDF document. Please refresh or try again.';
                this.pdfStatusMsgEl.classList.remove('hidden');
            }
        }
    }

    async renderPdfPage(num) {
        if (!this.pdfDoc || !this.pdfCanvasEl) return;

        const targetPage = Math.max(1, Math.min(this.pdfTotalPages, Number(num) || 1));
        if (this.pdfSampleOnly) {
            const maxSamplePage = Math.max(1, Math.ceil(this.pdfTotalPages * (this.pdfSamplePercent / 100)));
            if (targetPage > maxSamplePage) {
                if (this.lockedPanelEl) {
                    this.lockedPanelEl.classList.remove('hidden');
                    this.lockedPanelEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }
        }

        if (this.pdfViewMode === 'scroll') {
            this.scrollToPdfPage(targetPage);
            return;
        }

        if (this.pdfRendering) {
            this.pdfPendingPage = targetPage;
            return;
        }

        this.pdfRendering = true;
        const previousPage = this.pdfPage;
        try {
            if (this.pdfSingleStageEl) this.pdfSingleStageEl.classList.remove('hidden');
            if (this.pdfScrollStageEl) this.pdfScrollStageEl.classList.add('hidden');

            const page = await this.pdfDoc.getPage(targetPage);
            const unscaled = page.getViewport({ scale: 1 });
            const wrapWidth = this.pdfWrapEl ? Math.max(240, this.pdfWrapEl.clientWidth - 20) : 720;
            const wrapHeight = this.pdfWrapEl ? Math.max(240, this.pdfWrapEl.clientHeight - 20) : 560;
            const isSpread = this.pdfViewMode === 'spread';
            const availW = isSpread ? Math.max(200, (wrapWidth - 16) / 2) : wrapWidth;

            let scale = this.pdfScale;
            if (this.pdfFitMode === 'width') {
                scale = Math.max(0.4, Math.min(2.8, availW / unscaled.width));
            } else if (this.pdfFitMode === 'page' || scale === null) {
                scale = Math.max(0.35, Math.min(2.8, Math.min(availW / unscaled.width, wrapHeight / unscaled.height)));
            }
            this.pdfLastRenderedScale = scale;

            const viewport = page.getViewport({ scale });
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const canvas = this.pdfCanvasEl;
            const ctx = canvas.getContext('2d');

            canvas.width = Math.floor(viewport.width * dpr);
            canvas.height = Math.floor(viewport.height * dpr);
            canvas.style.width = `${Math.floor(viewport.width)}px`;
            canvas.style.height = `${Math.floor(viewport.height)}px`;

            await page.render({
                canvasContext: ctx,
                viewport,
                transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null,
            }).promise;

            // Render second page in 2P Book Spread mode
            if (this.pdfCanvasRightEl) {
                const maxAllowed = this.pdfSampleOnly
                    ? Math.max(1, Math.ceil(this.pdfTotalPages * (this.pdfSamplePercent / 100)))
                    : this.pdfTotalPages;
                if (isSpread && targetPage + 1 <= maxAllowed) {
                    const rightPage = await this.pdfDoc.getPage(targetPage + 1);
                    const rightViewport = rightPage.getViewport({ scale });
                    const rCanvas = this.pdfCanvasRightEl;
                    rCanvas.width = Math.floor(rightViewport.width * dpr);
                    rCanvas.height = Math.floor(rightViewport.height * dpr);
                    rCanvas.style.width = `${Math.floor(rightViewport.width)}px`;
                    rCanvas.style.height = `${Math.floor(rightViewport.height)}px`;
                    rCanvas.classList.remove('hidden');
                    await rightPage.render({
                        canvasContext: rCanvas.getContext('2d'),
                        viewport: rightViewport,
                        transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null,
                    }).promise;
                } else {
                    this.pdfCanvasRightEl.classList.add('hidden');
                }
            }

            this.updatePdfPageUiState(targetPage, scale);

            if (targetPage !== previousPage && this.pdfWrapEl) {
                this.pdfWrapEl.scrollTop = 0;
                this.pdfWrapEl.scrollLeft = 0;
            }

            // Prefetch next page in background for faster page turns
            const prefetchTarget = isSpread ? targetPage + 2 : targetPage + 1;
            if (prefetchTarget <= this.pdfTotalPages) {
                this.pdfDoc.getPage(prefetchTarget).catch(() => {});
            }

            this.updatePdfProgressBarAndSync(targetPage);
        } finally {
            this.pdfRendering = false;
            if (this.pdfPendingPage !== null) {
                const next = this.pdfPendingPage;
                this.pdfPendingPage = null;
                this.renderPdfPage(next);
            }
        }
    }

    updatePdfPageUiState(targetPage, scale) {
        this.pdfPage = targetPage;
        this.currentCfi = `pdf-page-${targetPage}`;
        if (this.pdfPageInputEl) this.pdfPageInputEl.value = String(targetPage);
        if (this.pdfPageSliderEl) this.pdfPageSliderEl.value = String(targetPage);
        if (this.pdfZoomLabelEl) {
            this.pdfZoomLabelEl.textContent = `${Math.round(scale * 100)}%`;
        }
        if (this.pdfFloatingPillEl) {
            const pct = Math.round((targetPage / this.pdfTotalPages) * 100);
            const pStr = formatReaderNumber(targetPage, this.config.language);
            const tStr = formatReaderNumber(this.pdfTotalPages, this.config.language);
            const pctStr = formatReaderNumber(pct, this.config.language);
            this.pdfFloatingPillEl.textContent = `${pStr} / ${tStr} · ${pctStr}%`;
        }
        this.updatePdfToolbarActiveButtons();
    }

    updatePdfProgressBarAndSync(targetPage) {
        const percent = Math.round((targetPage / this.pdfTotalPages) * 100);
        this.lastComputedPercent = percent;
        this.lastComputedPage = targetPage;
        this.lastComputedTotalPages = this.pdfTotalPages;

        if (this.progressBarEl) {
            this.progressBarEl.style.width = `${percent}%`;
        }
        if (this.progressTextEl) {
            const template = this.config.i18n.pageProgress || 'Page :page of :total';
            const pageStr = this.config.language === 'bn' ? toBnDigits(String(targetPage)) : String(targetPage);
            const totalStr = this.config.language === 'bn' ? toBnDigits(String(this.pdfTotalPages)) : String(this.pdfTotalPages);
            const pctStr = this.config.language === 'bn' ? toBnDigits(String(percent)) : String(percent);
            this.progressTextEl.textContent = `${template.replace(':page', pageStr).replace(':total', totalStr)} (${pctStr}%)`;
        }
        if (this.timeLeftEl) {
            const remainingPages = Math.max(0, this.pdfTotalPages - targetPage);
            const minsLeft = Math.max(1, Math.ceil(remainingPages * 1.5));
            const tpl = this.config.i18n.timeLeft || ':minutes min left in chapter';
            this.timeLeftEl.textContent = tpl.replace(':minutes', formatReaderNumber(minsLeft, this.config.language));
        }
        if (this.chapterTitleEl) {
            const pStr = formatReaderNumber(targetPage, this.config.language);
            const tStr = formatReaderNumber(this.pdfTotalPages, this.config.language);
            this.chapterTitleEl.textContent = `${this.config.bookTitle || 'PDF'} · ${pStr}/${tStr}`;
        }

        this.syncProgress(false);
    }

    updatePdfToolbarActiveButtons() {
        const toggleActive = (id, active) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('bg-brand', 'text-white', 'border-brand', 'bg-surface', 'text-navy', 'border-border-warm');
            if (active) {
                el.classList.add('bg-brand', 'text-white', 'border-brand');
            } else {
                el.classList.add('bg-surface', 'text-navy', 'border-border-warm');
            }
        };
        toggleActive('btn-pdf-fit-page', this.pdfFitMode === 'page');
        toggleActive('btn-pdf-zoom-fit', this.pdfFitMode === 'width');
        toggleActive('btn-pdf-mode-single', this.pdfViewMode === 'single');
        toggleActive('btn-pdf-mode-spread', this.pdfViewMode === 'spread');
        toggleActive('btn-pdf-mode-scroll', this.pdfViewMode === 'scroll');
    }

    syncPdfPinButton() {
        if (!this.pdfPinBtn) return;
        this.pdfPinBtn.setAttribute('aria-pressed', this.pdfChromePinned ? 'true' : 'false');
        this.pdfPinBtn.classList.remove('bg-brand', 'text-white', 'border-brand', 'bg-surface', 'text-navy', 'border-border-warm');
        if (this.pdfChromePinned) {
            this.pdfPinBtn.classList.add('bg-brand', 'text-white', 'border-brand');
        } else {
            this.pdfPinBtn.classList.add('bg-surface', 'text-navy', 'border-border-warm');
        }
    }

    setPdfChromeHidden(hidden) {
        if (!this.config.isFixedLayout) return;
        if (hidden && this.pdfChromePinned) return;
        this.pdfChromeAutoHidden = Boolean(hidden);
        [this.headerEl, this.footerEl].forEach((el) => {
            if (el) el.classList.toggle('hidden', this.pdfChromeAutoHidden);
        });
        if (this.pdfExitFocusBtn && !this.pdfFocusMode) {
            this.pdfExitFocusBtn.classList.toggle('hidden', !this.pdfChromeAutoHidden);
        }
        if (this.pdfFloatingPillEl) {
            this.pdfFloatingPillEl.classList.toggle('hidden', !(this.pdfChromeAutoHidden || this.pdfFocusMode));
        }
    }

    syncPdfComfortButtons() {
        const trimBtn = document.getElementById('btn-pdf-trim');
        const trimState = document.getElementById('pdf-trim-state');
        if (trimBtn && trimState) {
            trimBtn.setAttribute('aria-pressed', this.pdfTrimMargins ? 'true' : 'false');
            trimBtn.classList.toggle('border-brand', this.pdfTrimMargins);
            trimState.textContent = this.pdfTrimMargins ? 'ON' : 'OFF';
        }
        const contrastBtn = document.getElementById('btn-pdf-contrast');
        const contrastState = document.getElementById('pdf-contrast-state');
        if (contrastBtn && contrastState) {
            contrastBtn.setAttribute('aria-pressed', this.pdfContrastBoost ? 'true' : 'false');
            contrastBtn.classList.toggle('border-brand', this.pdfContrastBoost);
            contrastState.textContent = this.pdfContrastBoost ? 'ON' : 'OFF';
        }
    }

    pruneScrollCanvases(centerPage) {
        if (!this.pdfScrollStageEl) return;
        const keepMin = centerPage - 6;
        const keepMax = centerPage + 6;
        for (const p of Array.from(this.pdfRenderedScrollPages)) {
            if (p >= keepMin && p <= keepMax) continue;
            const slot = this.pdfScrollStageEl.querySelector(`[data-pdf-scroll-page="${p}"]`);
            if (!slot) continue;
            const c = slot.querySelector('canvas');
            if (c) {
                slot.style.minHeight = `${c.offsetHeight || 500}px`;
                slot.style.width = `${c.offsetWidth || 360}px`;
                c.width = 0;
                c.height = 0;
            }
            slot.innerHTML = `<span class="text-xs opacity-50">${p} / ${this.pdfTotalPages}</span>`;
            this.pdfRenderedScrollPages.delete(p);
        }
    }

    async setPdfViewMode(mode) {
        if (!this.pdfDoc || this.pdfViewMode === mode) return;
        this.pdfViewMode = mode;
        this.updatePdfToolbarActiveButtons();

        if (mode === 'scroll') {
            await this.initPdfScrollStage();
        } else {
            if (this.pdfScrollObserver) {
                this.pdfScrollObserver.disconnect();
                this.pdfScrollObserver = null;
            }
            this.pdfRenderedScrollPages.clear();
            if (this.pdfScrollStageEl) {
                this.pdfScrollStageEl.innerHTML = '';
                this.pdfScrollStageEl.classList.add('hidden');
            }
            if (this.pdfSingleStageEl) this.pdfSingleStageEl.classList.remove('hidden');
            await this.renderPdfPage(this.pdfPage);
        }
    }

    async initPdfScrollStage() {
        if (!this.pdfDoc || !this.pdfScrollStageEl || !this.pdfWrapEl) return;
        if (this.pdfSingleStageEl) this.pdfSingleStageEl.classList.add('hidden');
        this.pdfScrollStageEl.classList.remove('hidden');
        this.pdfScrollStageEl.classList.add('flex');
        this.pdfScrollStageEl.innerHTML = '';
        this.pdfRenderedScrollPages.clear();

        const firstPage = await this.pdfDoc.getPage(1);
        const unscaled = firstPage.getViewport({ scale: 1 });
        const isMobile = window.innerWidth < 640;
        const rawW = this.pdfWrapEl.clientWidth;
        const targetWidth = isMobile
            ? Math.max(280, rawW)
            : (this.pdfFitMode === 'width'
                ? Math.max(320, rawW - 48)
                : Math.min(740, Math.max(320, rawW - 48)));
        const scale = this.pdfFitMode === 'custom' && this.pdfScale
            ? this.pdfScale
            : Math.max(0.5, Math.min(2.6, targetWidth / unscaled.width));
        this.pdfLastRenderedScale = scale;
        const estVp = firstPage.getViewport({ scale });

        const maxAllowed = this.pdfSampleOnly
            ? Math.max(1, Math.ceil(this.pdfTotalPages * (this.pdfSamplePercent / 100)))
            : this.pdfTotalPages;

        const frag = document.createDocumentFragment();
        for (let p = 1; p <= maxAllowed; p++) {
            const slot = document.createElement('div');
            slot.dataset.pdfScrollPage = String(p);
            slot.className = 'flex justify-center items-center rounded shadow-sm bg-white/60';
            slot.style.minHeight = `${Math.floor(estVp.height)}px`;
            slot.style.width = `${Math.floor(estVp.width)}px`;
            slot.style.maxWidth = '100%';
            slot.innerHTML = `<span class="text-xs opacity-50">${p} / ${this.pdfTotalPages}</span>`;
            frag.appendChild(slot);
        }
        this.pdfScrollStageEl.appendChild(frag);

        if (this.pdfScrollObserver) this.pdfScrollObserver.disconnect();
        this.pdfScrollObserver = new IntersectionObserver((entries) => {
            for (const entry of entries) {
                const pageNum = Number(entry.target.getAttribute('data-pdf-scroll-page'));
                if (!pageNum) continue;
                if (entry.isIntersecting) {
                    this.renderScrollSlot(entry.target, pageNum, scale);
                    if (entry.intersectionRatio > 0.25) {
                        this.updatePdfPageUiState(pageNum, scale);
                        this.updatePdfProgressBarAndSync(pageNum);
                        this.pruneScrollCanvases(pageNum);
                    }
                }
            }
        }, {
            root: this.pdfWrapEl,
            rootMargin: '350px 0px',
            threshold: [0.05, 0.3],
        });

        this.pdfScrollStageEl.querySelectorAll('[data-pdf-scroll-page]').forEach((el) => {
            this.pdfScrollObserver.observe(el);
        });

        this.scrollToPdfPage(this.pdfPage);
    }

    async renderScrollSlot(slot, pageNum, scale) {
        if (this.pdfRenderedScrollPages.has(pageNum) || !this.pdfDoc) return;
        this.pdfRenderedScrollPages.add(pageNum);
        try {
            const page = await this.pdfDoc.getPage(pageNum);
            const vp = page.getViewport({ scale });
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const canvas = document.createElement('canvas');
            canvas.className = 'shadow-md rounded bg-white transition-[filter] duration-200';
            canvas.width = Math.floor(vp.width * dpr);
            canvas.height = Math.floor(vp.height * dpr);
            canvas.style.width = `${Math.floor(vp.width)}px`;
            canvas.style.height = `${Math.floor(vp.height)}px`;
            this.applyPdfCanvasTheme(canvas);

            slot.innerHTML = '';
            slot.style.minHeight = 'auto';
            slot.style.width = 'auto';
            slot.style.overflow = 'hidden';
            slot.appendChild(canvas);

            await page.render({
                canvasContext: canvas.getContext('2d'),
                viewport: vp,
                transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null,
            }).promise;
        } catch {
            this.pdfRenderedScrollPages.delete(pageNum);
        }
    }

    scrollToPdfPage(pageNum) {
        if (!this.pdfScrollStageEl) return;
        const slot = this.pdfScrollStageEl.querySelector(`[data-pdf-scroll-page="${pageNum}"]`);
        if (slot) {
            slot.scrollIntoView({ behavior: 'auto', block: 'start' });
            this.updatePdfPageUiState(pageNum, this.pdfLastRenderedScale);
            this.updatePdfProgressBarAndSync(pageNum);
        }
    }

    togglePdfFocus(forceState = null) {
        if (!this.config.isFixedLayout) return;
        this.pdfFocusMode = forceState === null ? !this.pdfFocusMode : Boolean(forceState);

        [this.headerEl, this.footerEl, this.pdfToolbarEl].forEach((el) => {
            if (el) el.classList.toggle('hidden', this.pdfFocusMode);
        });
        if (this.pdfExitFocusBtn) {
            this.pdfExitFocusBtn.classList.toggle('hidden', !this.pdfFocusMode);
        }
        if (this.pdfFloatingPillEl) {
            this.pdfFloatingPillEl.classList.toggle('hidden', !(this.pdfFocusMode || this.pdfChromeAutoHidden));
        }

        if (this.pdfFocusMode && document.documentElement.requestFullscreen && !document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(() => {});
        } else if (!this.pdfFocusMode && document.fullscreenElement && document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
        }

        requestAnimationFrame(() => {
            if (this.pdfDoc && this.pdfViewMode !== 'scroll') {
                this.renderPdfPage(this.pdfPage);
            }
        });
    }

    registerServiceWorker() {
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(() => {});
        }
    }

    csrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    }

    getDeviceId() {
        let id = localStorage.getItem('learnvow_device_fp');
        if (!id) {
            id = 'web-' + Math.random().toString(36).slice(2) + Date.now().toString(36);
            localStorage.setItem('learnvow_device_fp', id);
        }
        return id;
    }

    applyShellAppearance() {
        const theme = THEMES[this.settings.theme] || THEMES.white;
        if (this.shellEl) {
            this.shellEl.style.backgroundColor = theme.bg;
            this.shellEl.style.color = theme.fg;
            this.shellEl.style.filter = `brightness(${this.settings.brightness}%)`;
        }
        [this.headerEl, this.footerEl, this.pdfToolbarEl].forEach((el) => {
            if (!el) return;
            el.style.backgroundColor = theme.panel;
            el.style.color = theme.fg;
            el.style.borderColor = theme.border;
        });
        if (this.pdfWrapEl) {
            this.pdfWrapEl.style.backgroundColor = theme.bg;
        }
        this.applyPdfCanvasTheme(this.pdfCanvasEl);
        this.applyPdfCanvasTheme(this.pdfCanvasRightEl);
        if (this.pdfScrollStageEl) {
            this.pdfScrollStageEl.querySelectorAll('canvas').forEach((c) => this.applyPdfCanvasTheme(c));
        }
        if (this.fallbackEl) {
            this.fallbackEl.style.fontFamily = FONT_STACKS[this.settings.fontFamily];
            this.fallbackEl.style.fontSize = `${FONT_SIZES[this.settings.sizeStep - 1]}px`;
            this.fallbackEl.style.lineHeight = String(this.settings.lineHeight);
            this.fallbackEl.style.paddingLeft = `${MARGINS[this.settings.margin]}px`;
            this.fallbackEl.style.paddingRight = `${MARGINS[this.settings.margin]}px`;
        }
        this.applyRenditionTheme();
        this.syncSettingsInputs();
    }

    applyPdfCanvasTheme(canvas) {
        if (!canvas) return;
        const contrastVal = this.pdfContrastBoost ? 'contrast(1.22)' : 'contrast(1.05)';
        if (this.settings.theme === 'night') {
            canvas.style.filter = `invert(0.9) hue-rotate(180deg) ${contrastVal}`;
        } else if (this.settings.theme === 'sepia') {
            canvas.style.filter = `sepia(0.32) brightness(0.96) ${this.pdfContrastBoost ? 'contrast(1.18)' : ''}`.trim();
        } else {
            canvas.style.filter = this.pdfContrastBoost ? 'contrast(1.22)' : 'none';
        }
        canvas.style.transform = this.pdfTrimMargins ? 'scale(1.16)' : 'none';
        canvas.style.transformOrigin = 'center center';
        if (canvas.parentElement) {
            canvas.parentElement.style.overflow = this.pdfTrimMargins ? 'hidden' : '';
        }
    }

    applyRenditionTheme() {
        if (!this.rendition) return;
        const theme = THEMES[this.settings.theme] || THEMES.white;
        const px = FONT_SIZES[this.settings.sizeStep - 1];
        const marginPx = MARGINS[this.settings.margin];

        this.rendition.themes.default({
            body: {
                background: `${theme.bg} !important`,
                color: `${theme.fg} !important`,
                'font-family': `${FONT_STACKS[this.settings.fontFamily]} !important`,
                'font-size': `${px}px !important`,
                'line-height': `${this.settings.lineHeight} !important`,
                padding: `18px ${marginPx}px !important`,
                ...(this.config.isPaid
                    ? { '-webkit-user-select': 'none', 'user-select': 'none' }
                    : {}),
            },
            'p, li, div': {
                'font-family': `${FONT_STACKS[this.settings.fontFamily]} !important`,
                'line-height': `${this.settings.lineHeight} !important`,
            },
        });
    }

    syncSettingsInputs() {
        const setVal = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.value = String(val);
        };
        setVal('setting-font-family', this.settings.fontFamily);
        setVal('setting-size-step', this.settings.sizeStep);
        setVal('setting-line-height', this.settings.lineHeight);
        setVal('setting-margin', this.settings.margin);
        setVal('setting-brightness', this.settings.brightness);

        document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
            const active = btn.getAttribute('data-theme-btn') === this.settings.theme;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('ring-2', active);
            btn.classList.toggle('ring-brand', active);
        });
        document.querySelectorAll('[data-mode-btn]').forEach((btn) => {
            const active = btn.getAttribute('data-mode-btn') === this.settings.mode;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('bg-brand', active);
            btn.classList.toggle('text-white', active);
        });
    }

    async loadChapter(chapterNumber) {
        if (this.viewerEl) {
            this.viewerEl.classList.remove('hidden');
            this.viewerEl.innerHTML = '<div class="p-8 space-y-4 animate-pulse"><div class="h-6 w-2/5 rounded bg-border-warm/60"></div><div class="h-4 w-full rounded bg-border-warm/40"></div><div class="h-4 w-5/6 rounded bg-border-warm/40"></div><p class="text-xs opacity-60 pt-2">Loading chapter…</p></div>';
        }
        const modeParam = this.config.sampleMode ? '?mode=sample' : '';
        const url = `/api/v1/books/${encodeURIComponent(this.config.bookSlug)}/chapters/${chapterNumber}${modeParam}`;

        let payload = null;
        try {
            const res = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Device-Id': this.getDeviceId(),
                    'X-Device-Platform': 'web',
                },
                credentials: 'same-origin',
            });

            if (res.status === 403) {
                this.showLockedPanel();
                return;
            }
            if (!res.ok) {
                throw new Error(`HTTP ${res.status}`);
            }
            payload = await res.json();
        } catch {
            // Try offline Cache Storage if network failed
            if ('caches' in window) {
                const cache = await caches.open(CHAPTER_CACHE_NAME);
                const cached = await cache.match(url);
                if (cached) {
                    payload = await cached.json();
                }
            }
        }

        if (!payload || !payload.chapter) {
            this.showLockedPanel();
            return;
        }

        this.hideLockedPanel();
        this.currentChapterNumber = payload.chapter.chapter_number;
        this.currentChapter = payload.chapter;
        this.currentCfi = `epubcfi(/6/${this.currentChapterNumber}!/4/2/2:0)`;

        if (this.chapterTitleEl) {
            this.chapterTitleEl.textContent = payload.chapter.title;
        }

        await this.renderChapterContent(payload.book, payload.chapter);
        this.updateProgressIndicators(0);
        this.syncProgress(true);
    }

    async renderChapterContent(book, chapter) {
        // Always populate accessible fallback layer, and show it right away: it carries the
        // same chapter HTML the rendition will, so the reader can start reading while the
        // EPUB engine is still loading instead of staring at a skeleton.
        if (this.fallbackEl) {
            const safeHtml = DOMPurify.sanitize(chapter.content_html || '', {
                USE_PROFILES: { html: true },
                FORBID_TAGS: ['script', 'style', 'iframe', 'object', 'embed', 'form'],
                FORBID_ATTR: ['onerror', 'onload', 'onclick', 'onmouseover', 'style'],
            });
            this.fallbackEl.innerHTML = safeHtml;
            this.attachWordLongPress(this.fallbackEl);
            this.fallbackEl.classList.remove('hidden');
        }

        if (!this.viewerEl) {
            return;
        }

        // Hide the skeleton now that real text is on screen.
        this.viewerEl.classList.add('hidden');

        try {
            if (this.bookInstance) {
                this.bookInstance.destroy();
                this.bookInstance = null;
                this.rendition = null;
            }
            this.viewerEl.innerHTML = '';

            const buffer = await buildVirtualEpubBlob(
                book.title,
                chapter.title,
                chapter.content_html || '',
                this.config.language || 'bn'
            );

            const { ePub } = await loadEpubEngine();
            this.bookInstance = ePub(buffer);
            this.rendition = this.bookInstance.renderTo(this.viewerEl, {
                width: '100%',
                height: this.settings.mode === 'scroll' ? '100%' : '68vh',
                flow: this.settings.mode === 'scroll' ? 'scrolled-doc' : 'paginated',
                manager: this.settings.mode === 'scroll' ? 'continuous' : 'default',
                spread: 'none',
            });

            this.applyRenditionTheme();

            this.rendition.hooks.content.register((contents) => {
                const doc = contents.document;
                if (this.config.isPaid) {
                    doc.addEventListener('contextmenu', (e) => e.preventDefault());
                    doc.addEventListener('copy', (e) => e.preventDefault());
                    doc.addEventListener('cut', (e) => e.preventDefault());
                }
                this.attachWordLongPress(doc.body);
            });

            this.rendition.on('relocated', (location) => {
                if (location?.start?.cfi) {
                    this.currentCfi = location.start.cfi;
                }
                const pct = location?.start?.percentage || 0;
                this.updateProgressIndicators(pct);
                this.syncProgress(false);
            });

            await this.rendition.display();
            if (this.fallbackEl) {
                this.fallbackEl.classList.add('hidden');
            }
            this.viewerEl.classList.remove('hidden');
        } catch {
            if (this.viewerEl) this.viewerEl.classList.add('hidden');
            if (this.fallbackEl) this.fallbackEl.classList.remove('hidden');
        }
    }

    updateProgressIndicators(withinChapterFraction = 0) {
        const totalChapters = Math.max(1, this.config.chapters.length);
        const chapterIdx = Math.max(0, this.currentChapterNumber - 1);
        const overallFraction = Math.min(1, (chapterIdx + Math.max(0, Math.min(1, withinChapterFraction))) / totalChapters);
        const percent = Math.round(overallFraction * 100);

        const totalPages = Math.max(1, Number(this.config.totalPages || 1));
        const currentPage = Math.max(1, Math.min(totalPages, Math.round(overallFraction * totalPages) || 1));

        const estMinutes = Math.max(1, Number(this.currentChapter?.estimated_minutes || 4));
        const minsLeft = Math.max(1, Math.ceil(estMinutes * (1 - Math.max(0, Math.min(0.95, withinChapterFraction)))));

        this.lastComputedPercent = percent;
        this.lastComputedPage = currentPage;
        this.lastComputedTotalPages = totalPages;

        if (this.progressBarEl) {
            this.progressBarEl.style.width = `${percent}%`;
        }
        if (this.progressTextEl) {
            const template = this.config.i18n.pageProgress || 'Page :page of :total';
            const pageStr = formatReaderNumber(currentPage, this.config.language);
            const totalStr = formatReaderNumber(totalPages, this.config.language);
            const pctStr = formatReaderNumber(percent, this.config.language);
            this.progressTextEl.textContent = `${template.replace(':page', pageStr).replace(':total', totalStr)} (${pctStr}%)`;
        }
        if (this.timeLeftEl) {
            const tpl = this.config.i18n.timeLeft || ':minutes min left in chapter';
            this.timeLeftEl.textContent = tpl.replace(':minutes', formatReaderNumber(minsLeft, this.config.language));
        }
    }

    startReadingTimer() {
        setInterval(() => {
            if (!document.hidden) {
                this.readingSeconds += 5;
            }
            if (Date.now() - this.lastSyncedAt >= 30000) {
                this.syncProgress(false);
            }
        }, 5000);
    }

    async syncProgress(force = false) {
        if (!this.config.isAuthenticated || !this.currentChapter) return;

        const now = Date.now();
        if (!force && now - this.lastSyncedAt < 30000) {
            return;
        }
        this.lastSyncedAt = now;

        const payload = {
            book_slug: this.config.bookSlug,
            cfi: this.currentCfi,
            percent: this.lastComputedPercent || 0,
            chapter: this.currentChapter.title,
            page: this.lastComputedPage || 1,
            total_pages: this.lastComputedTotalPages || 100,
            reading_seconds: this.readingSeconds,
            device_id: this.getDeviceId(),
        };

        try {
            const res = await fetch('/api/v1/reading-progress', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify(payload),
            });

            if (res.ok && this.syncBadgeEl) {
                this.syncBadgeEl.textContent = this.config.i18n.synced;
            }
        } catch {
            this.queueOfflineProgress(payload);
            if (this.syncBadgeEl) {
                this.syncBadgeEl.textContent = this.config.i18n.syncOfflineQueued;
            }
        }
    }

    queueOfflineProgress(payload) {
        try {
            const queue = JSON.parse(localStorage.getItem(OFFLINE_QUEUE_KEY) || '[]');
            queue.push(payload);
            localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(queue.slice(-10)));
        } catch {
            // ignore
        }
    }

    async flushOfflineQueue() {
        if (!this.config.isAuthenticated || !navigator.onLine) return;
        try {
            const queue = JSON.parse(localStorage.getItem(OFFLINE_QUEUE_KEY) || '[]');
            if (!queue.length) return;
            const latest = queue[queue.length - 1];
            const res = await fetch('/api/v1/reading-progress', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify(latest),
            });
            if (res.ok) {
                localStorage.removeItem(OFFLINE_QUEUE_KEY);
            }
        } catch {
            // keep queued
        }
    }

    attachWordLongPress(rootEl) {
        if (!rootEl) return;
        const triggerLookup = (target, clientX, clientY) => {
            const word = this.extractWordFromEvent(target, clientX, clientY);
            if (word && word.length >= 2) {
                this.lookupDictionary(word);
            }
        };

        rootEl.addEventListener('pointerdown', (e) => {
            clearTimeout(this.pressTimer);
            this.pressTimer = setTimeout(() => triggerLookup(e.target, e.clientX, e.clientY), 450);
        });
        rootEl.addEventListener('pointerup', () => clearTimeout(this.pressTimer));
        rootEl.addEventListener('pointercancel', () => clearTimeout(this.pressTimer));
        rootEl.addEventListener('dblclick', (e) => triggerLookup(e.target, e.clientX, e.clientY));
    }

    extractWordFromEvent(target, x, y) {
        const doc = target?.ownerDocument || document;
        const selection = doc.getSelection?.()?.toString()?.trim();
        if (selection && !selection.includes(' ')) {
            return selection;
        }
        let range = null;
        if (doc.caretRangeFromPoint) {
            range = doc.caretRangeFromPoint(x, y);
        }
        if (range && range.startContainer && range.startContainer.nodeType === Node.TEXT_NODE) {
            const text = range.startContainer.textContent || '';
            const offset = range.startOffset;
            const left = text.slice(0, offset).match(/[\p{L}\p{M}]+$/u)?.[0] || '';
            const right = text.slice(offset).match(/^[\p{L}\p{M}]+/u)?.[0] || '';
            return (left + right).trim();
        }
        return '';
    }

    async lookupDictionary(word) {
        const panel = document.getElementById('drawer-dictionary');
        const input = document.getElementById('dict-word-input');
        const resultEl = document.getElementById('dict-result');
        if (panel) panel.classList.remove('hidden');
        if (input) input.value = word;
        if (!resultEl) return;

        resultEl.textContent = '…';
        try {
            const res = await fetch(`/api/v1/dictionary?word=${encodeURIComponent(word)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (!data.found || !data.entry) {
                resultEl.innerHTML = `<p class="text-sm opacity-80">${(this.config.i18n.dictNotFound || 'Not found').replace(':word', word.replace(/</g, '&lt;'))}</p>`;
                return;
            }
            const e = data.entry;
            resultEl.innerHTML = `
                <div class="space-y-2">
                    <div>
                        <p class="font-serif text-xl font-bold text-brand-deep">${escapeHtml(e.word)}</p>
                        <p class="text-xs opacity-75">${escapeHtml(e.pronunciation || '')} ${e.part_of_speech ? '· ' + escapeHtml(e.part_of_speech) : ''}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase opacity-70">${escapeHtml(this.config.i18n.meaningBn)}</p>
                        <p class="text-sm">${escapeHtml(e.meaning_bn)}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase opacity-70">${escapeHtml(this.config.i18n.meaningEn)}</p>
                        <p class="text-sm">${escapeHtml(e.meaning_en)}</p>
                    </div>
                    ${e.example_bn ? `<p class="text-xs italic opacity-80 border-t border-border-warm pt-2">${escapeHtml(e.example_bn)}</p>` : ''}
                    ${
                        this.config.canSaveVocabulary
                            ? `<div class="pt-2 border-t border-border-warm"><button type="button" id="btn-save-vocab" class="w-full min-h-10 rounded-lg bg-brand text-white text-xs font-semibold cursor-pointer">+ Save to My Vocabulary</button><p id="vocab-save-status" class="text-xs text-brand-deep mt-1"></p></div>`
                            : ''
                    }
                </div>
            `;
            document.getElementById('btn-save-vocab')?.addEventListener('click', async () => {
                const statusEl = document.getElementById('vocab-save-status');
                const saveRes = await fetch('/api/v1/vocabulary', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken(),
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        word: e.word,
                        book_slug: this.config.bookSlug,
                        meaning_bn: e.meaning_bn || '',
                        meaning_en: e.meaning_en || '',
                        pronunciation: e.pronunciation || '',
                    }),
                });
                if (saveRes.ok && statusEl) {
                    statusEl.textContent = '✓ Saved to My Vocabulary';
                }
            });
        } catch {
            resultEl.textContent = 'Offline — dictionary lookup unavailable.';
        }
    }

    bindPaidProtection() {
        if (!this.config.isPaid) return;
        document.addEventListener('contextmenu', (e) => {
            if (e.target instanceof Element && e.target.closest('#reader-stage')) e.preventDefault();
        });
        document.addEventListener('copy', (e) => {
            if (e.target instanceof Element && e.target.closest('#reader-stage')) e.preventDefault();
        });
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && ['c', 's', 'p', 'u'].includes(e.key.toLowerCase())) {
                e.preventDefault();
            }
        });
    }

    showLockedPanel() {
        if (this.lockedPanelEl) this.lockedPanelEl.classList.remove('hidden');
    }

    hideLockedPanel() {
        if (this.lockedPanelEl) this.lockedPanelEl.classList.add('hidden');
    }

    /**
     * A Guest tapped a feature that needs an account (bookmark / highlight).
     * Explain it in place instead of silently navigating away from the book.
     */
    showSignInPrompt() {
        document.querySelectorAll('[data-reader-drawer]').forEach((d) => d.classList.add('hidden'));
        if (!this.signInPromptEl) {
            window.location.href = this.config.signInUrl || '/login';
            return;
        }
        this.signInPromptEl.classList.remove('hidden');
        this.signInPromptEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    bindControls() {
        // Prev / Next navigation
        document.getElementById('btn-prev-chapter')?.addEventListener('click', () => {
            if (this.config.isFixedLayout && this.pdfDoc) {
                const step = this.pdfViewMode === 'spread' ? 2 : 1;
                if (this.pdfPage > 1) {
                    this.renderPdfPage(Math.max(1, this.pdfPage - step));
                }
                return;
            }
            if (this.rendition && this.settings.mode === 'paginated') {
                this.rendition.prev().catch(() => {});
            }
            if (this.currentChapterNumber > 1) {
                this.loadChapter(this.currentChapterNumber - 1);
            }
        });
        document.getElementById('btn-next-chapter')?.addEventListener('click', () => {
            if (this.config.isFixedLayout && this.pdfDoc) {
                const step = this.pdfViewMode === 'spread' ? 2 : 1;
                if (this.pdfPage < this.pdfTotalPages) {
                    this.renderPdfPage(Math.min(this.pdfTotalPages, this.pdfPage + step));
                }
                return;
            }
            if (this.currentChapterNumber < this.config.chapters.length) {
                this.loadChapter(this.currentChapterNumber + 1);
            }
        });

        // PDF-specific controls (zoom, fit-width/fit-page, 1P/2P/Scroll, focus, scrubber, tap-edge, swipe)
        document.getElementById('btn-pdf-zoom-in')?.addEventListener('click', () => {
            if (!this.pdfDoc) return;
            const base = this.pdfFitMode === 'custom' && this.pdfScale ? this.pdfScale : this.pdfLastRenderedScale;
            this.pdfFitMode = 'custom';
            this.pdfScale = Math.min(3.5, Number((base + 0.25).toFixed(2)));
            if (this.pdfViewMode === 'scroll') {
                this.initPdfScrollStage();
            } else {
                this.renderPdfPage(this.pdfPage);
            }
        });
        document.getElementById('btn-pdf-zoom-out')?.addEventListener('click', () => {
            if (!this.pdfDoc) return;
            const base = this.pdfFitMode === 'custom' && this.pdfScale ? this.pdfScale : this.pdfLastRenderedScale;
            this.pdfFitMode = 'custom';
            this.pdfScale = Math.max(0.4, Number((base - 0.25).toFixed(2)));
            if (this.pdfViewMode === 'scroll') {
                this.initPdfScrollStage();
            } else {
                this.renderPdfPage(this.pdfPage);
            }
        });
        document.getElementById('btn-pdf-zoom-fit')?.addEventListener('click', () => {
            if (!this.pdfDoc) return;
            this.pdfFitMode = 'width';
            this.pdfScale = null;
            if (this.pdfViewMode === 'scroll') {
                this.initPdfScrollStage();
            } else {
                this.renderPdfPage(this.pdfPage);
            }
        });
        document.getElementById('btn-pdf-fit-page')?.addEventListener('click', () => {
            if (!this.pdfDoc) return;
            this.pdfFitMode = 'page';
            this.pdfScale = null;
            if (this.pdfViewMode === 'scroll') {
                this.setPdfViewMode('single');
            } else {
                this.renderPdfPage(this.pdfPage);
            }
        });
        document.getElementById('btn-pdf-mode-single')?.addEventListener('click', () => {
            this.pdfFitMode = 'page';
            this.pdfScale = null;
            this.setPdfViewMode('single');
        });
        document.getElementById('btn-pdf-mode-spread')?.addEventListener('click', () => {
            this.pdfFitMode = 'page';
            this.pdfScale = null;
            this.setPdfViewMode('spread');
        });
        document.getElementById('btn-pdf-mode-scroll')?.addEventListener('click', () => {
            this.pdfFitMode = 'comfortable';
            this.pdfScale = null;
            this.setPdfViewMode('scroll');
        });
        this.pdfPinBtn?.addEventListener('click', () => {
            this.pdfChromePinned = !this.pdfChromePinned;
            localStorage.setItem('learnvow_pdf_pin', this.pdfChromePinned ? '1' : '0');
            this.syncPdfPinButton();
            if (this.pdfChromePinned) {
                this.setPdfChromeHidden(false);
            }
        });
        document.getElementById('btn-pdf-focus')?.addEventListener('click', () => this.togglePdfFocus());
        this.pdfExitFocusBtn?.addEventListener('click', () => {
            if (this.pdfFocusMode) {
                this.togglePdfFocus(false);
            } else {
                this.setPdfChromeHidden(false);
            }
        });

        if (this.pdfWrapEl) {
            let lastScrollTop = 0;
            this.pdfWrapEl.addEventListener('scroll', () => {
                if (!this.config.isFixedLayout || this.pdfFocusMode || this.pdfChromePinned) return;
                const st = this.pdfWrapEl.scrollTop;
                if (st > lastScrollTop + 35 && st > 90) {
                    this.setPdfChromeHidden(true);
                    lastScrollTop = st;
                } else if (st < lastScrollTop - 25 || st <= 10) {
                    this.setPdfChromeHidden(false);
                    lastScrollTop = st;
                }
            }, { passive: true });
        }

        if (this.pdfPageSliderEl) {
            this.pdfPageSliderEl.addEventListener('input', () => {
                if (this.pdfPageInputEl) this.pdfPageInputEl.value = this.pdfPageSliderEl.value;
            });
            this.pdfPageSliderEl.addEventListener('change', () => {
                const p = Number(this.pdfPageSliderEl.value);
                if (Number.isFinite(p) && this.pdfDoc) this.renderPdfPage(p);
            });
        }

        if (this.pdfWrapEl) {
            let touchStartX = 0;
            let touchStartY = 0;
            let touchMoved = false;
            let lastTapAt = 0;
            this.pdfWrapEl.addEventListener('touchstart', (e) => {
                if (e.touches.length === 1) {
                    touchStartX = e.touches[0].clientX;
                    touchStartY = e.touches[0].clientY;
                    touchMoved = false;
                }
            }, { passive: true });
            this.pdfWrapEl.addEventListener('touchmove', (e) => {
                if (e.touches.length === 1) {
                    const dx = Math.abs(e.touches[0].clientX - touchStartX);
                    const dy = Math.abs(e.touches[0].clientY - touchStartY);
                    if (dx > 12 || dy > 12) touchMoved = true;
                }
            }, { passive: true });
            this.pdfWrapEl.addEventListener('touchend', (e) => {
                if (!this.config.isFixedLayout || !this.pdfDoc || e.changedTouches.length !== 1) return;
                const now = Date.now();
                if (!touchMoved && now - lastTapAt < 300) {
                    lastTapAt = 0;
                    if (this.pdfFitMode === 'custom') {
                        this.pdfFitMode = this.pdfViewMode === 'scroll' ? 'comfortable' : 'page';
                        this.pdfScale = null;
                    } else {
                        this.pdfFitMode = 'custom';
                        this.pdfScale = Number((this.pdfLastRenderedScale * 1.45).toFixed(2));
                    }
                    if (this.pdfViewMode === 'scroll') {
                        this.initPdfScrollStage();
                    } else {
                        this.renderPdfPage(this.pdfPage);
                    }
                    return;
                }
                lastTapAt = touchMoved ? 0 : now;

                if (this.pdfViewMode === 'scroll') {
                    if (!touchMoved) {
                        this.setPdfChromeHidden(!this.pdfChromeAutoHidden);
                    }
                    return;
                }
                const dx = e.changedTouches[0].clientX - touchStartX;
                const dy = e.changedTouches[0].clientY - touchStartY;
                const zoomedWide = this.pdfWrapEl.scrollWidth > this.pdfWrapEl.clientWidth + 8;

                // Horizontal swipe
                if (!zoomedWide && Math.abs(dx) > 65 && Math.abs(dy) < 50) {
                    const step = this.pdfViewMode === 'spread' ? 2 : 1;
                    if (dx < 0 && this.pdfPage < this.pdfTotalPages) {
                        this.renderPdfPage(Math.min(this.pdfTotalPages, this.pdfPage + step));
                    } else if (dx > 0 && this.pdfPage > 1) {
                        this.renderPdfPage(Math.max(1, this.pdfPage - step));
                    }
                    return;
                }

                // Tap-edge / center-focus
                if (!touchMoved && !zoomedWide && Math.abs(dx) < 10 && Math.abs(dy) < 10) {
                    const rect = this.pdfWrapEl.getBoundingClientRect();
                    const relX = (e.changedTouches[0].clientX - rect.left) / Math.max(1, rect.width);
                    const step = this.pdfViewMode === 'spread' ? 2 : 1;
                    if (relX < 0.2 && this.pdfPage > 1) {
                        this.renderPdfPage(Math.max(1, this.pdfPage - step));
                    } else if (relX > 0.8 && this.pdfPage < this.pdfTotalPages) {
                        this.renderPdfPage(Math.min(this.pdfTotalPages, this.pdfPage + step));
                    } else if (relX >= 0.2 && relX <= 0.8) {
                        this.togglePdfFocus();
                    }
                }
            }, { passive: true });
        }

        let resizeTimer = null;
        window.addEventListener('resize', () => {
            if (!this.config.isFixedLayout || !this.pdfDoc || this.pdfViewMode === 'scroll') return;
            if (this.pdfFitMode === 'custom') return;
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => this.renderPdfPage(this.pdfPage), 160);
        });
        const jumpToPdfPage = () => {
            if (!this.pdfDoc || !this.pdfPageInputEl) return;
            const p = Number(this.pdfPageInputEl.value);
            if (Number.isFinite(p)) {
                this.renderPdfPage(p);
            }
        };
        document.getElementById('btn-pdf-page-go')?.addEventListener('click', jumpToPdfPage);
        this.pdfPageInputEl?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                jumpToPdfPage();
            }
        });
        window.addEventListener('keydown', (e) => {
            if (!this.config.isFixedLayout || !this.pdfDoc) return;
            const tag = (e.target?.tagName || '').toLowerCase();
            if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
            const step = this.pdfViewMode === 'spread' ? 2 : 1;
            if (e.key === 'ArrowRight') {
                e.preventDefault();
                if (this.pdfPage < this.pdfTotalPages) this.renderPdfPage(Math.min(this.pdfTotalPages, this.pdfPage + step));
            } else if (e.key === 'ArrowLeft') {
                e.preventDefault();
                if (this.pdfPage > 1) this.renderPdfPage(Math.max(1, this.pdfPage - step));
            } else if (e.key === 'f' || e.key === 'F') {
                e.preventDefault();
                this.togglePdfFocus();
            } else if (e.key === 'Escape' && this.pdfFocusMode) {
                this.togglePdfFocus(false);
            }
        });

        // TOC links
        document.querySelectorAll('[data-toc-chapter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const num = Number(btn.getAttribute('data-toc-chapter'));
                document.getElementById('drawer-toc')?.classList.add('hidden');
                this.loadChapter(num);
            });
        });

        // Drawer toggles
        document.querySelectorAll('[data-toggle-drawer]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.getAttribute('data-toggle-drawer');
                document.querySelectorAll('[data-reader-drawer]').forEach((d) => {
                    if (d.id !== targetId) d.classList.add('hidden');
                });
                document.getElementById(targetId)?.classList.toggle('hidden');
            });
        });
        document.querySelectorAll('[data-close-drawers]').forEach((btn) => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-reader-drawer]').forEach((d) => d.classList.add('hidden'));
            });
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('[data-reader-drawer]').forEach((d) => d.classList.add('hidden'));
            }
        });

        // Settings bindings
        document.querySelectorAll('[data-theme-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.settings.theme = btn.getAttribute('data-theme-btn');
                saveSettings(this.settings);
                this.applyShellAppearance();
            });
        });
        document.querySelectorAll('[data-mode-btn]').forEach((btn) => {
            btn.addEventListener('click', () => {
                this.settings.mode = btn.getAttribute('data-mode-btn');
                saveSettings(this.settings);
                this.syncSettingsInputs();
                if (this.currentChapter) {
                    this.renderChapterContent({ title: this.config.bookTitle }, this.currentChapter);
                }
            });
        });
        document.getElementById('setting-font-family')?.addEventListener('change', (e) => {
            this.settings.fontFamily = e.target.value;
            saveSettings(this.settings);
            this.applyShellAppearance();
        });
        document.getElementById('setting-size-step')?.addEventListener('input', (e) => {
            this.settings.sizeStep = Number(e.target.value);
            saveSettings(this.settings);
            this.applyShellAppearance();
        });
        document.getElementById('setting-line-height')?.addEventListener('change', (e) => {
            this.settings.lineHeight = Number(e.target.value);
            saveSettings(this.settings);
            this.applyShellAppearance();
        });
        document.getElementById('setting-margin')?.addEventListener('change', (e) => {
            this.settings.margin = e.target.value;
            saveSettings(this.settings);
            this.applyShellAppearance();
        });
        document.getElementById('setting-brightness')?.addEventListener('input', (e) => {
            this.settings.brightness = Number(e.target.value);
            saveSettings(this.settings);
            this.applyShellAppearance();
        });

        // In-book search
        document.getElementById('inbook-search-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const q = document.getElementById('inbook-search-input')?.value?.trim() || '';
            const listEl = document.getElementById('inbook-search-results');
            if (!q || !listEl) return;

            const res = await fetch(`/api/v1/books/${encodeURIComponent(this.config.bookSlug)}/search?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const data = await res.json();
            if (!data.matches || data.matches.length === 0) {
                listEl.innerHTML = `<p class="text-sm opacity-75">${this.config.i18n.noMatches}</p>`;
                return;
            }
            listEl.innerHTML = data.matches
                .map(
                    (m) => `
                    <button type="button" data-search-ch="${Number(m.chapter_number)}" class="w-full text-left p-3 rounded-xl border border-border-warm hover:bg-brand-soft/40 transition space-y-1 cursor-pointer">
                        <p class="text-xs font-bold text-brand-deep">${escapeHtml(m.chapter_title)}</p>
                        <p class="text-xs opacity-85 line-clamp-2">${escapeHtml(m.snippet)}</p>
                    </button>`
                )
                .join('');
            listEl.querySelectorAll('[data-search-ch]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.getElementById('drawer-search')?.classList.add('hidden');
                    this.loadChapter(Number(btn.getAttribute('data-search-ch')));
                });
            });
        });

        // Dictionary manual lookup
        document.getElementById('dict-search-form')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const word = document.getElementById('dict-word-input')?.value?.trim() || '';
            if (word) this.lookupDictionary(word);
        });

        // Bookmark save
        document.getElementById('btn-save-bookmark')?.addEventListener('click', async () => {
            if (!this.config.isAuthenticated) {
                this.showSignInPrompt();
                return;
            }
            if (!this.currentChapter) return;
            const res = await fetch('/api/v1/bookmarks', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    book_slug: this.config.bookSlug,
                    cfi: this.currentCfi || `epubcfi(/6/${this.currentChapterNumber}!/4/2/2:0)`,
                    chapter: this.currentChapter.title,
                    page: this.lastComputedPage || 1,
                    label: this.currentChapter.title,
                }),
            });
            if (res.ok && this.syncBadgeEl) {
                this.syncBadgeEl.textContent = '★ Bookmarked';
            }
        });

        // Highlight + Note form
        document.getElementById('highlight-form')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (!this.config.isAuthenticated) {
                this.showSignInPrompt();
                return;
            }
            const form = e.target;
            const res = await fetch('/api/v1/highlights', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': this.csrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    book_slug: this.config.bookSlug,
                    cfi_range: this.currentCfi || `epubcfi(/6/${this.currentChapterNumber}!/4/2/2,/1:0,/1:40)`,
                    selected_text: form.selected_text.value,
                    color: form.color.value,
                    note: form.note.value,
                    chapter: this.currentChapter?.title || '',
                }),
            });
            if (res.ok) {
                form.reset();
                document.getElementById('drawer-highlight')?.classList.add('hidden');
                if (this.syncBadgeEl) this.syncBadgeEl.textContent = 'Highlight saved';
            }
        });

        document.getElementById('btn-pdf-trim')?.addEventListener('click', () => {
            this.pdfTrimMargins = !this.pdfTrimMargins;
            localStorage.setItem('learnvow_pdf_trim', this.pdfTrimMargins ? '1' : '0');
            this.syncPdfComfortButtons();
            this.applyShellAppearance();
        });
        document.getElementById('btn-pdf-contrast')?.addEventListener('click', () => {
            this.pdfContrastBoost = !this.pdfContrastBoost;
            localStorage.setItem('learnvow_pdf_contrast', this.pdfContrastBoost ? '1' : '0');
            this.syncPdfComfortButtons();
            this.applyShellAppearance();
        });
        document.querySelectorAll('[data-jump-pdf-page]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const p = Number(btn.getAttribute('data-jump-pdf-page'));
                document.getElementById('drawer-bookmarks')?.classList.add('hidden');
                if (Number.isFinite(p) && this.pdfDoc) this.renderPdfPage(p);
            });
        });

        // Offline Cache Storage download (respects WiFi-only toggle)
        document.getElementById('btn-download-offline')?.addEventListener('click', async () => {
            if (!('caches' in window) || !this.config.canDownloadOffline) return;
            const statusEl = document.getElementById('offline-status');
            if (localStorage.getItem('learnvow_wifi_only') === '1') {
                const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
                if (conn && (conn.type === 'cellular' || ['slow-2g', '2g', '3g'].includes(conn.effectiveType))) {
                    if (statusEl) statusEl.textContent = 'WiFi-only mode is ON — connect to WiFi to download chapters.';
                    return;
                }
            }
            const cache = await caches.open(CHAPTER_CACHE_NAME);
            if (this.config.isFixedLayout && this.pdfCachedUrl) {
                if (statusEl) statusEl.textContent = 'Downloading PDF for offline reading…';
                const pdfRes = await fetch(this.pdfCachedUrl, { credentials: 'same-origin' });
                if (pdfRes.ok) {
                    const offlineKey = `/offline-pdf/${encodeURIComponent(this.config.bookSlug)}`;
                    await cache.put(offlineKey, pdfRes.clone());
                    if (statusEl) statusEl.textContent = `${this.config.i18n.offlineReady} (PDF cached)`;
                }
                return;
            }
            let saved = 0;
            for (const ch of this.config.chapters) {
                if (!ch.unlocked) continue;
                const url = `/api/v1/books/${encodeURIComponent(this.config.bookSlug)}/chapters/${ch.chapter_number}`;
                const res = await fetch(url, {
                    headers: {
                        Accept: 'application/json',
                        'X-Device-Id': this.getDeviceId(),
                        'X-Device-Platform': 'web',
                    },
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    await cache.put(url, res.clone());
                    saved++;
                }
            }
            if (statusEl) {
                statusEl.textContent = `${this.config.i18n.offlineReady} (${saved}/${this.config.chapters.length})`;
            }
        });

        document.getElementById('btn-remove-offline')?.addEventListener('click', async () => {
            if (!('caches' in window)) return;
            const cache = await caches.open(CHAPTER_CACHE_NAME);
            await cache.delete(`/offline-pdf/${encodeURIComponent(this.config.bookSlug)}`);
            for (const ch of this.config.chapters) {
                await cache.delete(`/api/v1/books/${encodeURIComponent(this.config.bookSlug)}/chapters/${ch.chapter_number}`);
            }
            const statusEl = document.getElementById('offline-status');
            if (statusEl) statusEl.textContent = '';
        });

        this.bindTts();
    }

    bindTts() {
        const playBtn = document.getElementById('btn-tts-play');
        const pauseBtn = document.getElementById('btn-tts-pause');
        const stopBtn = document.getElementById('btn-tts-stop');
        const rateEl = document.getElementById('tts-rate');
        const statusEl = document.getElementById('tts-status');
        if (!playBtn) return;

        const speakChapter = () => {
            if (!('speechSynthesis' in window)) {
                if (statusEl) statusEl.textContent = 'SpeechSynthesis unavailable in this browser.';
                return;
            }
            if (window.speechSynthesis.paused) {
                window.speechSynthesis.resume();
                if (statusEl) statusEl.textContent = 'Resumed reading aloud.';
                return;
            }
            window.speechSynthesis.cancel();
            const rawHtml = this.currentChapter?.html || this.fallbackEl?.textContent || '';
            const plain = rawHtml.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            if (!plain) return;

            const utterance = new SpeechSynthesisUtterance(plain);
            utterance.lang = this.config.language === 'en' ? 'en-US' : 'bn-BD';
            utterance.rate = Number(rateEl?.value || 1);
            utterance.onend = () => {
                if (statusEl) statusEl.textContent = 'Finished chapter.';
            };
            window.speechSynthesis.speak(utterance);
            if (statusEl) statusEl.textContent = `Reading aloud at ${utterance.rate}x…`;
        };

        playBtn.addEventListener('click', speakChapter);
        pauseBtn?.addEventListener('click', () => {
            if ('speechSynthesis' in window && window.speechSynthesis.speaking) {
                window.speechSynthesis.pause();
                if (statusEl) statusEl.textContent = 'Paused.';
            }
        });
        stopBtn?.addEventListener('click', () => {
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
                if (statusEl) statusEl.textContent = 'Stopped.';
            }
        });
        rateEl?.addEventListener('change', () => {
            if ('speechSynthesis' in window && window.speechSynthesis.speaking) {
                speakChapter();
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const configEl = document.getElementById('learnvow-reader-config');
    if (configEl) {
        const config = JSON.parse(configEl.textContent || '{}');
        window.learnVowReader = new LearnVowReader(config);
    }
});
