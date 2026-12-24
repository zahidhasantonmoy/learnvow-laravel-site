(function () {
  'use strict';

  var book = null;
  var rendition = null;
  var currentCfi = null;
  var currentChapter = '';
  var selection = null;
  var settings = loadSettings();
  var themes = ['white', 'sepia', 'night', 'paper'];
  var themeIndex = Math.max(0, themes.indexOf(settings.theme));

  function post(message) {
    try {
      if (window.OfflineReader && window.OfflineReader.postMessage) {
        window.OfflineReader.postMessage(JSON.stringify(message));
      }
    } catch (_) {}
  }

  function loadSettings() {
    try {
      var raw = window.localStorage.getItem('lv_offline_reader_settings');
      if (raw) return JSON.parse(raw);
    } catch (_) {}
    return { theme: 'white', fontSize: 18, lineHeight: 1.85 };
  }

  function saveSettings() {
    try {
      window.localStorage.setItem('lv_offline_reader_settings', JSON.stringify(settings));
    } catch (_) {}
  }

  function palette(theme) {
    switch (theme) {
      case 'sepia':
        return { canvas: '#F2EAD7', ink: '#24211B', muted: '#5C5446', chrome: '#E8DEC6', border: '#D6C9AD', accent: '#0F5C73' };
      case 'night':
        return { canvas: '#0B1117', ink: '#ECF2F8', muted: '#93A6B8', chrome: '#121B24', border: '#22303D', accent: '#56C2DE' };
      case 'paper':
        return { canvas: '#F6F8FA', ink: '#111827', muted: '#526071', chrome: '#FFFFFF', border: '#DCE4EC', accent: '#0F5C73' };
      default:
        return { canvas: '#FFFFFF', ink: '#111827', muted: '#526071', chrome: '#FFFFFF', border: '#DCE4EC', accent: '#0F5C73' };
    }
  }

  function applyChromeTheme() {
    var p = palette(settings.theme);
    var root = document.documentElement;
    root.style.setProperty('--canvas', p.canvas);
    root.style.setProperty('--ink', p.ink);
    root.style.setProperty('--muted', p.muted);
    root.style.setProperty('--chrome', p.chrome);
    root.style.setProperty('--border', p.border);
    root.style.setProperty('--accent', p.accent);
    if (rendition) {
      rendition.themes.register('lv-custom', {
        'html, body': {
          'background': p.canvas + ' !important',
          'color': p.ink + ' !important',
          'font-family': "'NotoSerifBengali', serif !important",
          'line-height': settings.lineHeight + ' !important'
        },
        'p, div, span, li, a, blockquote': {
          'color': p.ink + ' !important',
          'font-size': settings.fontSize + 'px !important',
          'line-height': settings.lineHeight + ' !important'
        },
        'a': { 'color': p.accent + ' !important' },
        '::selection': { 'background': 'rgba(254, 240, 138, 0.75) !important' }
      });
      rendition.themes.select('lv-custom');
      rendition.themes.fontSize(settings.fontSize + 'px');
      rendition.themes.override('line-height', String(settings.lineHeight));
    }
  }

  function setOverlayError(message) {
    document.getElementById('spinner').style.display = 'none';
    document.getElementById('errorText').textContent = message;
    document.getElementById('overlay').classList.remove('hidden');
  }

  function hideOverlay() {
    document.getElementById('overlay').classList.add('hidden');
  }

  function updateProgress(location) {
    var start = location && location.start ? location.start : {};
    currentCfi = start.cfi || currentCfi;
    currentChapter = (location && location.start && location.start.href) ? location.start.href : currentChapter;
    var percent = 0;
    if (book && book.locations && book.locations.length() > 0 && currentCfi) {
      try { percent = book.locations.percentageFromCfi(currentCfi) * 100; } catch (_) { percent = 0; }
    }
    var page = (start.displayed && start.displayed.page) ? start.displayed.page : null;
    var total = (start.displayed && start.displayed.total) ? start.displayed.total : null;
    var chapterLabel = '';
    try {
      if (location && location.start && location.start.href) {
        var nav = book.navigation.get(location.start.href);
        if (nav && nav.label) chapterLabel = nav.label.trim();
      }
    } catch (_) {}
    document.getElementById('chapterTitle').textContent = chapterLabel || 'LearnVow';
    document.getElementById('progressText').textContent = Math.round(percent) + '%' + (page && total ? ' · ' + page + '/' + total : '');
    post({ type: 'progress', cfi: currentCfi, percent: percent, chapter: chapterLabel || currentChapter, page: page, total_pages: total, at_end: !!(location && location.atEnd) });
  }

  function showSelectionBar() {
    document.getElementById('selectionbar').style.display = 'flex';
  }

  function hideSelectionBar() {
    document.getElementById('selectionbar').style.display = 'none';
    selection = null;
  }

  function bindContents(contents) {
    if (!contents || !contents.document || contents.document.__lvBound) return;
    contents.document.__lvBound = true;
    contents.document.addEventListener('selectionchange', function () {
      var sel = contents.window.getSelection();
      if (!sel || sel.isCollapsed) return;
      var text = (sel.toString() || '').trim();
      if (!text) return;
      try {
        var range = sel.getRangeAt(0);
        var cfiRange = contents.cfiFromRange(range);
        selection = { cfiRange: cfiRange, text: text };
        showSelectionBar();
      } catch (_) {}
    });
    contents.document.addEventListener('dblclick', function () {
      var sel = contents.window.getSelection();
      var text = (sel ? sel.toString() : '').trim();
      if (text) post({ type: 'dictionary', word: text.split(/\s+/)[0] });
    });
    contents.document.addEventListener('contextmenu', function (event) { event.preventDefault(); });
  }

  function applyHighlightsAndBookmarks(data) {
    if (!rendition || !data) return;
    (data.highlights || []).forEach(function (h) {
      try {
        rendition.annotations.highlight(h.cfi_range, { color: h.color, id: h.id }, function () {}, 'hl-' + h.color);
      } catch (_) {}
    });
    if (data.cfi) {
      try { rendition.display(data.cfi); } catch (_) {}
    }
  }

  function openToc() {
    var list = document.getElementById('tocList');
    list.innerHTML = '';
    var items = (book && book.navigation && book.navigation.toc) ? book.navigation.toc : [];
    function addItems(nodes, depth) {
      nodes.forEach(function (item) {
        if (item.label && item.href) {
          var btn = document.createElement('button');
          btn.className = 'toc-item';
          btn.style.paddingLeft = (16 + depth * 14) + 'px';
          btn.textContent = item.label.trim();
          btn.addEventListener('click', function () {
            document.getElementById('toc').classList.remove('open');
            rendition.display(item.href);
          });
          list.appendChild(btn);
        }
        if (item.subitems && item.subitems.length) addItems(item.subitems, depth + 1);
      });
    }
    addItems(items, 0);
    if (!list.children.length) {
      var empty = document.createElement('div');
      empty.className = 'toc-item';
      empty.textContent = 'No table of contents';
      list.appendChild(empty);
    }
    document.getElementById('toc').classList.add('open');
  }

  async function start() {
    try {
      applyChromeTheme();
      var response = await fetch('./book.epub', { cache: 'no-store' });
      if (!response.ok) throw new Error('Book file unavailable');
      var buffer = await response.arrayBuffer();
      book = ePub(buffer);
      rendition = book.renderTo('viewer', {
        width: '100%',
        height: '100%',
        spread: 'none',
        flow: 'paginated',
        allowScriptedContent: false
      });
      applyChromeTheme();

      rendition.on('relocated', updateProgress);
      rendition.on('rendered', function (section, view) {
        bindContents(view.contents);
        applyChromeTheme();
      });
      rendition.on('selected', function (cfiRange, contents) {
        var text = '';
        try { text = (contents.window.getSelection().toString() || '').trim(); } catch (_) {}
        if (!text) return;
        selection = { cfiRange: cfiRange, text: text };
        showSelectionBar();
      });

      var storedCfi = null;
      try {
        var slugKey = 'lv_cfi_' + (new URLSearchParams(window.location.search).get('slug') || 'book');
        storedCfi = window.localStorage.getItem(slugKey);
      } catch (_) {}
      await rendition.display(storedCfi || undefined);
      try {
        var slugKey2 = 'lv_cfi_' + (new URLSearchParams(window.location.search).get('slug') || 'book');
        if (currentCfi) window.localStorage.setItem(slugKey2, currentCfi);
      } catch (_) {}
      rendition.on('relocated', function (location) {
        try {
          var slugKey3 = 'lv_cfi_' + (new URLSearchParams(window.location.search).get('slug') || 'book');
          if (location && location.start && location.start.cfi) {
            window.localStorage.setItem(slugKey3, location.start.cfi);
          }
        } catch (_) {}
      });

      book.ready.then(function () {
        return book.locations.generate(1200);
      }).then(function () {
        hideOverlay();
        post({ type: 'ready' });
      }).catch(function () {
        hideOverlay();
        post({ type: 'ready' });
      });
    } catch (error) {
      setOverlayError('Could not open this offline book. ' + (error && error.message ? error.message : ''));
      post({ type: 'error', message: String(error && error.message ? error.message : error) });
    }
  }

  document.getElementById('prevBtn').addEventListener('click', function () { if (rendition) rendition.prev(); });
  document.getElementById('nextBtn').addEventListener('click', function () { if (rendition) rendition.next(); });
  document.getElementById('tocBtn').addEventListener('click', openToc);
  document.getElementById('tocClose').addEventListener('click', function () { document.getElementById('toc').classList.remove('open'); });
  document.getElementById('themeBtn').addEventListener('click', function () {
    themeIndex = (themeIndex + 1) % themes.length;
    settings.theme = themes[themeIndex];
    saveSettings();
    applyChromeTheme();
  });
  document.getElementById('fontUp').addEventListener('click', function () {
    settings.fontSize = Math.min(28, settings.fontSize + 1);
    saveSettings();
    applyChromeTheme();
  });
  document.getElementById('fontDown').addEventListener('click', function () {
    settings.fontSize = Math.max(14, settings.fontSize - 1);
    saveSettings();
    applyChromeTheme();
  });
  document.getElementById('bookmarkBtn').addEventListener('click', function () {
    if (!currentCfi) return;
    post({ type: 'bookmark_add', cfi: currentCfi, chapter: currentChapter, label: document.getElementById('chapterTitle').textContent });
  });
  document.getElementById('closeSelection').addEventListener('click', hideSelectionBar);
  document.getElementById('selectionbar').querySelectorAll('.swatch').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!selection || !rendition) return;
      var color = btn.getAttribute('data-color');
      var payload = { cfiRange: selection.cfiRange, text: selection.text, color: color, chapter: currentChapter };
      try {
        rendition.annotations.highlight(selection.cfiRange, {}, function () {}, 'hl-' + color);
      } catch (_) {}
      post({ type: 'highlight_add', cfi_range: selection.cfiRange, selected_text: selection.text, color: color, chapter: currentChapter });
      hideSelectionBar();
    });
  });
  document.getElementById('dictionaryBtn').addEventListener('click', function () {
    if (!selection) return;
    post({ type: 'dictionary', word: selection.text.split(/\s+/)[0] });
    hideSelectionBar();
  });

  window.LV = {
    applyData: applyHighlightsAndBookmarks,
    goToCfi: function (cfi) { if (rendition && cfi) { try { rendition.display(cfi); } catch (_) {} } },
    setSettings: function (next) {
      if (!next) return;
      if (next.theme) { settings.theme = next.theme; themeIndex = Math.max(0, themes.indexOf(settings.theme)); }
      if (next.fontSize) settings.fontSize = next.fontSize;
      if (next.lineHeight) settings.lineHeight = next.lineHeight;
      saveSettings();
      applyChromeTheme();
    }
  };

  document.addEventListener('DOMContentLoaded', start);
})();
