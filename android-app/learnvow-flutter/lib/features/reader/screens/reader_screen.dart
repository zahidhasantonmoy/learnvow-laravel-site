import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:screen_protector/screen_protector.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/services/refresh_signals.dart';
import '../../../core/storage/local_database.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/dictionary_sheet.dart';
import '../../account/data/account_repository.dart';
import '../../auth/data/session_controller.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../engagement/data/engagement_repository.dart';
import '../data/offline_download_service.dart';
import '../data/offline_reader_server.dart';
import '../data/reader_repository.dart';
import '../data/sync_service.dart';
import '../models/reader_models.dart';

Future<void> _secureScreen(bool enabled) async {
  try {
    if (enabled) {
      await ScreenProtector.preventScreenshotOn();
    } else {
      await ScreenProtector.preventScreenshotOff();
    }
  } catch (_) {
    // Desktop/widget tests do not register the Android channel.
  }
}

class OnlineReaderScreen extends ConsumerStatefulWidget {
  const OnlineReaderScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<OnlineReaderScreen> createState() => _OnlineReaderScreenState();
}

class _OnlineReaderScreenState extends ConsumerState<OnlineReaderScreen> {
  WebViewController? _controller;
  bool _loading = true;
  bool _pageLoading = true;
  bool _secure = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _prepare();
  }

  Future<void> _prepare() async {
    setState(() {
      _loading = true;
      _error = null;
      _controller = null;
    });
    try {
      final repository = ref.read(readerRepositoryProvider);
      final detail = await ref.read(catalogRepositoryProvider).book(widget.slug);
      final loggedIn = ref.read(isLoggedInProvider);
      String url;
      if (loggedIn) {
        final session = await repository.createReaderSession(widget.slug);
        url = session.url;
      } else {
        final base = ref.read(apiClientProvider).baseUrl.replaceFirst(RegExp(r'/api/v1/?$'), '');
        url = '$base/reader/${Uri.encodeComponent(widget.slug)}?embed=1';
      }
      if (!mounted) return;
      _secure = !detail.summary.isDrmFree;
      await _secureScreen(_secure);
      if (!mounted) return;
      final readerUri = Uri.tryParse(url);
      if (readerUri == null || !readerUri.hasScheme) {
        throw ApiException(message: context.l10n.errorGeneric);
      }
      final controller = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..setBackgroundColor(Theme.of(context).colorScheme.surface)
        ..setNavigationDelegate(
          NavigationDelegate(
            onPageStarted: (_) {
              if (mounted) setState(() => _pageLoading = true);
            },
            onPageFinished: (_) {
              if (mounted) setState(() => _pageLoading = false);
            },
            onWebResourceError: (error) {
              if (error.isForMainFrame == true && mounted && _pageLoading) {
                setState(() => _error = error.description);
              }
            },
            onNavigationRequest: (request) {
              final uri = Uri.tryParse(request.url);
              if (uri == null) return NavigationDecision.prevent;
              final sameHost = uri.host == readerUri.host && uri.port == readerUri.port;
              if (sameHost && (uri.path.startsWith('/reader') || uri.path.startsWith('/books'))) {
                return NavigationDecision.navigate;
              }
              if (sameHost && (uri.path.startsWith('/assets') || uri.path.startsWith('/fonts') || uri.path.startsWith('/build') || uri.path.startsWith('/storage'))) {
                return NavigationDecision.navigate;
              }
              launchUrl(uri, mode: LaunchMode.externalApplication);
              return NavigationDecision.prevent;
            },
          ),
        )
        ..loadRequest(readerUri);
      if (!mounted) return;
      setState(() {
        _controller = controller;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = friendlyError(context, error);
        _loading = false;
      });
    }
  }

  @override
  void dispose() {
    if (_secure) {
      unawaited(_secureScreen(false));
    }
    try {
      ref.read(dataRefreshProvider.notifier).bump();
    } catch (_) {}
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(context.l10n.readNow),
        actions: [
          IconButton(
            tooltip: context.l10n.dictionary,
            onPressed: () => showDictionarySheet(context, ref, bookSlug: widget.slug),
            icon: const Icon(Icons.translate_rounded),
          ),
          if (ref.watch(isLoggedInProvider))
            IconButton(
              tooltip: context.l10n.notebook,
              onPressed: () => context.push('/reader/${widget.slug}/notebook'),
              icon: const Icon(Icons.edit_note_rounded),
            ),
        ],
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) return AppErrorView(message: _error!, onRetry: _prepare);
    final controller = _controller;
    if (controller == null) return AppErrorView(message: context.l10n.errorGeneric, onRetry: _prepare);
    return Stack(
      children: [
        WebViewWidget(controller: controller),
        if (_pageLoading) const LinearProgressIndicator(minHeight: 3),
      ],
    );
  }
}

class OfflineReaderScreen extends ConsumerStatefulWidget {
  const OfflineReaderScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<OfflineReaderScreen> createState() => _OfflineReaderScreenState();
}

class _OfflineReaderScreenState extends ConsumerState<OfflineReaderScreen> {
  final OfflineReaderServer _server = OfflineReaderServer();
  WebViewController? _controller;
  DownloadRecord? _record;
  bool _loading = true;
  bool _pageLoading = true;
  bool _secure = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _prepare();
  }

  Future<void> _prepare() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final service = ref.read(offlineDownloadServiceProvider);
      final record = await service.find(widget.slug);
      if (!mounted) return;
      if (record == null) {
        throw ApiException(message: context.l10n.offlineDownloadUnavailable);
      }
      final locked = await service.isLocked(record);
      if (!mounted) return;
      if (locked) {
        throw ApiException(message: context.l10n.premiumOfflineLocked);
      }
      final url = await _server.start(bookFilePath: record.filePath);
      if (!mounted) return;
      _record = record;
      _secure = record.isPremium || record.isWatermarked;
      await _secureScreen(_secure);
      if (!mounted) return;
      final baseUri = Uri.parse(url);
      final controller = WebViewController()
        ..setJavaScriptMode(JavaScriptMode.unrestricted)
        ..setBackgroundColor(Theme.of(context).colorScheme.surface)
        ..addJavaScriptChannel('OfflineReader', onMessageReceived: _onJsMessage)
        ..setNavigationDelegate(
          NavigationDelegate(
            onPageStarted: (_) {
              if (mounted) setState(() => _pageLoading = true);
            },
            onPageFinished: (_) {
              if (mounted) setState(() => _pageLoading = false);
            },
            onNavigationRequest: (request) {
              final uri = Uri.tryParse(request.url);
              if (uri != null && uri.host == '127.0.0.1' && uri.port == baseUri.port) {
                return NavigationDecision.navigate;
              }
              return NavigationDecision.prevent;
            },
          ),
        )
        ..loadRequest(Uri.parse('$url?slug=${Uri.encodeQueryComponent(widget.slug)}'));
      if (!mounted) return;
      setState(() {
        _controller = controller;
        _loading = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = friendlyError(context, error);
        _loading = false;
      });
    }
  }

  void _onJsMessage(JavaScriptMessage message) {
    try {
      final data = jsonDecode(message.message);
      if (data is! Map) return;
      final type = data['type']?.toString();
      final sync = ref.read(syncServiceProvider);
      switch (type) {
        case 'progress':
          final percent = (data['percent'] as num?)?.toDouble() ?? 0;
          ref.read(localDatabaseProvider).updateDownloadProgress(widget.slug, percent);
          if (ref.read(isLoggedInProvider)) {
            unawaited(sync.enqueueProgress(
              slug: widget.slug,
              percent: percent,
              cfi: data['cfi']?.toString(),
              chapter: data['chapter']?.toString(),
              page: (data['page'] as num?)?.toInt(),
              totalPages: (data['total_pages'] as num?)?.toInt(),
            ).then((_) => sync.flush()));
          }
        case 'bookmark_add':
          if (ref.read(isLoggedInProvider)) {
            unawaited(sync.enqueueBookmarkAdd(
              slug: widget.slug,
              cfi: data['cfi']?.toString() ?? '',
              chapter: data['chapter']?.toString(),
              label: data['label']?.toString(),
            ).then((_) => sync.flush()));
            if (mounted) showAppSnack(context, context.l10n.bookmarks);
          }
        case 'highlight_add':
          if (ref.read(isLoggedInProvider)) {
            unawaited(sync.enqueueHighlightAdd(
              slug: widget.slug,
              cfiRange: data['cfi_range']?.toString() ?? '',
              selectedText: data['selected_text']?.toString() ?? '',
              color: data['color']?.toString() ?? 'yellow',
              chapter: data['chapter']?.toString(),
            ).then((_) => sync.flush()));
            if (mounted) showAppSnack(context, context.l10n.highlights);
          }
        case 'dictionary':
          final word = data['word']?.toString() ?? '';
          if (word.isNotEmpty) {
            showDictionarySheet(context, ref, initialWord: word, bookSlug: widget.slug);
          }
      }
    } catch (_) {}
  }

  @override
  void dispose() {
    if (_secure) {
      unawaited(_secureScreen(false));
    }
    unawaited(_server.close());
    try {
      ref.read(dataRefreshProvider.notifier).bump();
    } catch (_) {}
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_record?.title ?? context.l10n.offlineLibrary, maxLines: 1, overflow: TextOverflow.ellipsis),
      ),
      body: _buildBody(),
    );
  }

  Widget _buildBody() {
    if (_loading) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const CircularProgressIndicator(),
            const SizedBox(height: 12),
            Text(context.l10n.loading),
          ],
        ),
      );
    }
    if (_error != null) return AppErrorView(message: _error!, onRetry: _prepare);
    final controller = _controller;
    if (controller == null) return AppErrorView(message: context.l10n.errorGeneric, onRetry: _prepare);
    return Stack(
      children: [
        WebViewWidget(controller: controller),
        if (_pageLoading) const LinearProgressIndicator(minHeight: 3),
      ],
    );
  }
}

class NotebookScreen extends ConsumerStatefulWidget {
  const NotebookScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<NotebookScreen> createState() => _NotebookScreenState();
}

class _NotebookScreenState extends ConsumerState<NotebookScreen> {
  late Future<NotebookData> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<NotebookData> _load() => ref.read(readerRepositoryProvider).notebook(widget.slug);

  void _reload() {
    setState(() => _future = _load());
  }

  Future<void> _deleteBookmark(int id) async {
    try {
      await ref.read(readerRepositoryProvider).deleteBookmark(id);
      _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  Future<void> _deleteHighlight(int id) async {
    try {
      await ref.read(readerRepositoryProvider).deleteHighlight(id);
      _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  Future<void> _editNote(HighlightModel highlight) async {
    final controller = TextEditingController(text: highlight.note ?? '');
    final saved = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.notes),
        content: TextField(controller: controller, maxLines: 4, decoration: InputDecoration(labelText: context.l10n.notes)),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.save)),
        ],
      ),
    );
    if (saved == true) {
      try {
        await ref.read(readerRepositoryProvider).updateHighlight(highlight.id, note: controller.text.trim());
        if (mounted) {
          showAppSnack(context, context.l10n.changesSaved);
          _reload();
        }
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    controller.dispose();
  }

  Future<void> _shareQuote(HighlightModel highlight) async {
    try {
      final result = await ref.read(engagementRepositoryProvider).createQuoteCard(highlight.id);
      final data = asMap(result['data']);
      final url = data['share_url']?.toString() ?? data['image_url']?.toString() ?? '';
      if (url.isNotEmpty) {
        await shareLink(url, text: highlight.selectedText);
      }
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.notebook)),
      body: FutureBuilder<NotebookData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final data = snapshot.data!;
          final progress = data.progress;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (progress != null)
                InfoCard(
                  child: Row(
                    children: [
                      Expanded(child: Text(l10n.readingProgress('${progress.percent.round()}'))),
                      Text('${progress.page ?? 0}/${progress.totalPages ?? 0}', style: Theme.of(context).textTheme.bodySmall),
                    ],
                  ),
                ),
              const SizedBox(height: 18),
              Text(l10n.highlights, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 8),
              if (data.highlights.isEmpty)
                Text(context.isBengali ? 'কোনো হাইলাইট নেই।' : 'No highlights yet.', style: Theme.of(context).textTheme.bodySmall)
              else
                ...data.highlights.map(
                  (h) => Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: InfoCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 8),
                            decoration: BoxDecoration(
                              color: _highlightColor(h.color),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: Text(h.selectedText, style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: AppColors.ink)),
                          ),
                          if (h.note != null && h.note!.isNotEmpty) ...[
                            const SizedBox(height: 8),
                            Text(h.note!, style: Theme.of(context).textTheme.bodyMedium),
                          ],
                          Row(
                            children: [
                              TextButton.icon(
                                onPressed: () => _editNote(h),
                                icon: const Icon(Icons.edit_note_rounded, size: 18),
                                label: Text(l10n.notes),
                              ),
                              TextButton.icon(
                                onPressed: () => _shareQuote(h),
                                icon: const Icon(Icons.share_outlined, size: 18),
                                label: Text(l10n.share),
                              ),
                              const Spacer(),
                              IconButton(
                                tooltip: l10n.delete,
                                onPressed: () => _deleteHighlight(h.id),
                                icon: const Icon(Icons.delete_outline_rounded),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              const SizedBox(height: 18),
              Text(l10n.bookmarks, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 8),
              if (data.bookmarks.isEmpty)
                Text(context.isBengali ? 'কোনো বুকমার্ক নেই।' : 'No bookmarks yet.', style: Theme.of(context).textTheme.bodySmall)
              else
                ...data.bookmarks.map(
                  (b) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.bookmark_outline_rounded),
                    title: Text(b.label ?? b.chapter ?? b.cfi, maxLines: 2, overflow: TextOverflow.ellipsis),
                    subtitle: b.chapter == null ? null : Text(b.chapter!),
                    trailing: IconButton(
                      tooltip: l10n.delete,
                      onPressed: () => _deleteBookmark(b.id),
                      icon: const Icon(Icons.delete_outline_rounded),
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }

  Color _highlightColor(String color) {
    switch (color) {
      case 'green':
        return const Color(0xFFBBF7D0);
      case 'blue':
        return const Color(0xFFBAE6FD);
      case 'pink':
        return const Color(0xFFFBCFE8);
      default:
        return const Color(0xFFFEF08A);
    }
  }
}
