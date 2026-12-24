import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/bn_numeral.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/storage/local_database.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../auth/data/session_controller.dart';
import '../../reader/data/offline_download_service.dart';
import '../../reader/data/sync_service.dart';
import '../data/library_repository.dart';
import '../models/library_models.dart';

class LibraryScreen extends ConsumerWidget {
  const LibraryScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final loggedIn = ref.watch(isLoggedInProvider);
    if (!loggedIn) {
      return Scaffold(
        appBar: AppBar(title: Text(l10n.library)),
        body: AppEmptyView(
          title: l10n.loginRequired,
          icon: Icons.lock_outline_rounded,
          action: FilledButton(
            onPressed: () => context.push('/login?redirect=%2Flibrary'),
            child: Text(l10n.login),
          ),
        ),
      );
    }
    return DefaultTabController(
      length: 5,
      child: Scaffold(
        appBar: AppBar(
          title: Text(l10n.library),
          actions: [
            IconButton(
              tooltip: l10n.offlineLibrary,
              onPressed: () => context.push('/offline-library'),
              icon: const Icon(Icons.download_done_rounded),
            ),
          ],
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            tabs: [
              Tab(text: context.isBengali ? 'সব' : 'All'),
              Tab(text: l10n.owned),
              Tab(text: l10n.premium),
              Tab(text: l10n.free),
              Tab(text: l10n.completed),
            ],
          ),
        ),
        body: Column(
          children: [
            const OfflineBanner(),
            Expanded(
              child: TabBarView(
                children: const [
                  _LibraryTabView(tab: 'all', key: ValueKey('all')),
                  _LibraryTabView(tab: 'owned', key: ValueKey('owned')),
                  _LibraryTabView(tab: 'premium', key: ValueKey('premium')),
                  _LibraryTabView(tab: 'free', key: ValueKey('free')),
                  _LibraryTabView(tab: 'completed', key: ValueKey('completed')),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _LibraryTabView extends ConsumerStatefulWidget {
  const _LibraryTabView({super.key, required this.tab});

  final String tab;

  @override
  ConsumerState<_LibraryTabView> createState() => _LibraryTabViewState();
}

class _LibraryTabViewState extends ConsumerState<_LibraryTabView> with AutomaticKeepAliveClientMixin {
  final List<LibraryItem> _items = [];
  int _page = 1;
  int _lastPage = 1;
  bool _loading = true;
  bool _loadingMore = false;
  String? _error;

  @override
  bool get wantKeepAlive => true;

  @override
  void initState() {
    super.initState();
    _fetch(reset: true);
  }

  Future<void> _fetch({required bool reset}) async {
    if (reset) {
      setState(() {
        _loading = true;
        _error = null;
        _page = 1;
        _items.clear();
      });
    } else {
      if (_loadingMore || _page >= _lastPage) return;
      setState(() => _loadingMore = true);
    }
    try {
      final page = await ref.read(libraryRepositoryProvider).fetch(
            tab: widget.tab,
            page: reset ? 1 : _page + 1,
          );
      if (!mounted) return;
      setState(() {
        _items.addAll(page.items);
        _page = page.currentPage;
        _lastPage = page.lastPage;
        _loading = false;
        _loadingMore = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = friendlyError(context, error);
        _loading = false;
        _loadingMore = false;
      });
    }
  }

  Future<void> _open(String location) async {
    await context.push(location);
    if (mounted) await _fetch(reset: true);
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    if (_loading) return const SingleChildScrollView(child: LoadingList(count: 4));
    if (_error != null && _items.isEmpty) {
      return AppErrorView(message: _error!, onRetry: () => _fetch(reset: true));
    }
    if (_items.isEmpty) {
      return RefreshIndicator(
        onRefresh: () => _fetch(reset: true),
        child: ListView(
          children: [
            SizedBox(
              height: 360,
              child: AppEmptyView(
                title: context.l10n.emptyLibrary,
                icon: Icons.auto_stories_outlined,
                action: OutlinedButton(
                  onPressed: () => context.go('/home'),
                  child: Text(context.l10n.browse),
                ),
              ),
            ),
          ],
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: () => _fetch(reset: true),
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        itemCount: _items.length + (_page < _lastPage ? 1 : 0),
        separatorBuilder: (_, __) => const SizedBox(height: 12),
        itemBuilder: (context, index) {
          if (index >= _items.length) {
            return OutlinedButton(
              onPressed: _loadingMore ? null : () => _fetch(reset: false),
              child: _loadingMore
                  ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                  : Text(context.isBengali ? 'আরও দেখুন' : 'Load more'),
            );
          }
          final item = _items[index];
          return _LibraryItemCard(item: item, onRead: () => _open('/reader/${item.slug}'), onListen: () => _open('/audiobook/${item.slug}'));
        },
      ),
    );
  }
}

class _LibraryItemCard extends ConsumerWidget {
  const _LibraryItemCard({required this.item, required this.onRead, required this.onListen});

  final LibraryItem item;
  final VoidCallback onRead;
  final VoidCallback onListen;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(settingsProvider).locale;
    final percent = item.progressPercent.round();
    return InfoCard(
      padding: const EdgeInsets.all(12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 70,
            child: InkWell(
              onTap: () => context.push('/books/${item.slug}'),
              child: BookCover(url: item.covers.best, radius: 8),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(item.displayTitle(locale), maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
                if (item.author != null) Text(item.author!, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
                const SizedBox(height: 8),
                ProgressLine(value: item.progressPercent / 100),
                const SizedBox(height: 4),
                Text(
                  context.l10n.readingProgress(BnNumeral.convert(percent)),
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(color: AppColors.primary),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    FilledButton.tonalIcon(
                      onPressed: onRead,
                      icon: const Icon(Icons.menu_book_rounded, size: 18),
                      label: Text(context.l10n.readNow),
                    ),
                    if (item.hasAudiobook)
                      OutlinedButton.icon(
                        onPressed: onListen,
                        icon: const Icon(Icons.headphones_rounded, size: 18),
                        label: Text(context.l10n.listen),
                      ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class OfflineLibraryScreen extends ConsumerStatefulWidget {
  const OfflineLibraryScreen({super.key});

  @override
  ConsumerState<OfflineLibraryScreen> createState() => _OfflineLibraryScreenState();
}

class _OfflineLibraryScreenState extends ConsumerState<OfflineLibraryScreen> {
  late Future<List<DownloadRecord>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(offlineDownloadServiceProvider).list();
  }

  void _reload() {
    setState(() => _future = ref.read(offlineDownloadServiceProvider).list());
  }

  Future<void> _remove(DownloadRecord record) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.removeDownload),
        content: Text(record.title),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.delete)),
        ],
      ),
    );
    if (confirmed != true) return;
    await ref.read(offlineDownloadServiceProvider).remove(record);
    _reload();
  }

  @override
  Widget build(BuildContext context) {
    final sync = ref.watch(syncServiceProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(context.l10n.offlineLibrary),
        actions: [
          IconButton(
            tooltip: context.l10n.retry,
            onPressed: () => ref.read(syncServiceProvider).flush(),
            icon: const Icon(Icons.sync_rounded),
          ),
        ],
      ),
      body: Column(
        children: [
          const OfflineBanner(),
          ValueListenableBuilder<int>(
            valueListenable: sync.pendingCount,
            builder: (context, count, _) => count == 0
                ? const SizedBox.shrink()
                : Container(
                    width: double.infinity,
                    color: AppColors.infoBg,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                    child: Text(
                      context.l10n.syncPending(count),
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(color: AppColors.info),
                    ),
                  ),
          ),
          Expanded(
            child: FutureBuilder<List<DownloadRecord>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const Center(child: CircularProgressIndicator());
                }
                if (snapshot.hasError) {
                  return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
                }
                final records = snapshot.data ?? const [];
                if (records.isEmpty) {
                  return AppEmptyView(
                    title: context.l10n.offlineLibrary,
                    subtitle: context.isBengali ? 'অফলাইনে পড়ার জন্য কোনো বই ডাউনলোড করা হয়নি।' : 'No books downloaded for offline reading yet.',
                    icon: Icons.download_for_offline_outlined,
                  );
                }
                return RefreshIndicator(
                  onRefresh: () async => _reload(),
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: records.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 12),
                    itemBuilder: (context, index) {
                      final record = records[index];
                      return FutureBuilder<bool>(
                        future: ref.read(offlineDownloadServiceProvider).isLocked(record),
                        builder: (context, lockSnapshot) {
                          final locked = lockSnapshot.data ?? false;
                          return InfoCard(
                            padding: const EdgeInsets.all(12),
                            child: Row(
                              children: [
                                SizedBox(width: 60, child: BookCover(localPath: record.coverPath, radius: 8)),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(record.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
                                      Text(record.author, style: Theme.of(context).textTheme.bodySmall),
                                      if (locked)
                                        Padding(
                                          padding: const EdgeInsets.only(top: 6),
                                          child: Text(context.l10n.premiumOfflineLocked, style: const TextStyle(color: AppColors.warning, fontSize: 12)),
                                        ),
                                    ],
                                  ),
                                ),
                                Column(
                                  children: [
                                    IconButton(
                                      tooltip: context.l10n.readNow,
                                      onPressed: locked ? null : () => context.push('/offline-reader/${record.slug}'),
                                      icon: const Icon(Icons.menu_book_rounded),
                                    ),
                                    IconButton(
                                      tooltip: context.l10n.removeDownload,
                                      onPressed: () => _remove(record),
                                      icon: const Icon(Icons.delete_outline_rounded),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          );
                        },
                      );
                    },
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}
