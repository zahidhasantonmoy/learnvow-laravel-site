import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/bn_numeral.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/services/refresh_signals.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../auth/data/session_controller.dart';
import '../../library/data/library_repository.dart';
import '../../library/models/library_models.dart';
import '../data/catalog_repository.dart';
import '../models/catalog_models.dart';

class HomeScreen extends ConsumerStatefulWidget {
  const HomeScreen({super.key});

  @override
  ConsumerState<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends ConsumerState<HomeScreen> {
  late Future<_HomeData> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        ref.listenManual<bool>(isLoggedInProvider, (_, __) {
          if (mounted) setState(() => _future = _load());
        });
        ref.listenManual<int>(dataRefreshProvider, (_, __) {
          if (mounted) setState(() => _future = _load());
        });
      }
    });
  }

  Future<_HomeData> _load() async {
    final rails = await ref.read(catalogRepositoryProvider).homeRails();
    List<LibraryItem> continueItems = const [];
    List<BookSummary> forYou = const [];
    if (ref.read(isLoggedInProvider)) {
      try {
        final page = await ref.read(libraryRepositoryProvider).fetch(tab: 'all', perPage: 8);
        continueItems = page.items.where((item) => item.progressPercent > 0 && !item.completed).toList();
      } catch (_) {}
      // Personalised rail. Never block the home screen on it: a guest has no
      // recommendations and a failure here must not empty the catalog.
      try {
        forYou = await ref.read(catalogRepositoryProvider).forYou();
      } catch (_) {}
    }
    return _HomeData(rails: rails, continueItems: continueItems, forYou: forYou);
  }

  Future<void> _refresh() async {
    final future = _load();
    setState(() => _future = future);
    await future;
  }

  void _openBook(BookSummary book) => context.push('/books/${book.slug}');

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final user = ref.watch(currentUserProvider);
    final premium = user?.isPremium ?? false;
    return Scaffold(
      appBar: AppBar(
        title: const AppLogo(compact: true),
        actions: [
          IconButton(
            tooltip: l10n.notifications,
            onPressed: () => context.push(user == null ? '/login' : '/notifications'),
            icon: const Icon(Icons.notifications_none_rounded),
          ),
        ],
      ),
      body: Column(
        children: [
          const OfflineBanner(),
          Expanded(
            child: FutureBuilder<_HomeData>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const SingleChildScrollView(child: LoadingList(count: 6));
                }
                if (snapshot.hasError) {
                  return AppErrorView(
                    message: friendlyError(context, snapshot.error!),
                    onRetry: _refresh,
                  );
                }
                final data = snapshot.data!;
                return RefreshIndicator(
                  onRefresh: _refresh,
                  child: ListView(
                    padding: const EdgeInsets.only(bottom: 28),
                    children: [
                      if (data.continueItems.isNotEmpty) ...[
                        SectionHeader(title: l10n.continueReading),
                        SizedBox(
                          height: 178,
                          child: ListView.separated(
                            padding: const EdgeInsets.symmetric(horizontal: 16),
                            scrollDirection: Axis.horizontal,
                            itemCount: data.continueItems.length,
                            separatorBuilder: (_, __) => const SizedBox(width: 12),
                            itemBuilder: (context, index) => _ContinueCard(item: data.continueItems[index]),
                          ),
                        ),
                      ],
                      if (!premium) const AdSlot(),
                      if (!premium)
                        Padding(
                          padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
                          child: InkWell(
                            borderRadius: BorderRadius.circular(14),
                            onTap: () => context.push('/subscription'),
                            child: InfoCard(
                              color: Theme.of(context).colorScheme.secondaryContainer,
                              child: Row(
                                children: [
                                  Icon(Icons.workspace_premium_rounded, color: Theme.of(context).colorScheme.onSecondaryContainer),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(l10n.premiumTitle, style: Theme.of(context).textTheme.titleMedium?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer)),
                                        const SizedBox(height: 2),
                                        Text(l10n.premiumSubtitle, style: Theme.of(context).textTheme.bodySmall?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer)),
                                      ],
                                    ),
                                  ),
                                  const Icon(Icons.chevron_right_rounded),
                                ],
                              ),
                            ),
                          ),
                        ),
                      if (data.rails.categories.isNotEmpty) ...[
                        SectionHeader(title: l10n.categories, actionLabel: l10n.seeAll, onAction: () => context.push('/search')),
                        SizedBox(
                          height: 46,
                          child: ListView.separated(
                            padding: const EdgeInsets.symmetric(horizontal: 16),
                            scrollDirection: Axis.horizontal,
                            itemCount: data.rails.categories.length,
                            separatorBuilder: (_, __) => const SizedBox(width: 8),
                            itemBuilder: (context, index) {
                              final category = data.rails.categories[index];
                              return ActionChip(
                                label: Text(category.displayName(ref.watch(settingsProvider).locale)),
                                onPressed: () => context.push('/search?category=${category.slug}'),
                              );
                            },
                          ),
                        ),
                      ],
                      if (data.forYou.isNotEmpty) ...[
                        SectionHeader(title: context.isBengali ? 'আপনার জন্য' : 'For you'),
                        BookRail(books: data.forYou, onTap: _openBook),
                      ],
                      if (data.rails.free.isNotEmpty) ...[
                        SectionHeader(title: l10n.freeBooks),
                        BookRail(books: data.rails.free, onTap: _openBook),
                      ],
                      if (data.rails.premium.isNotEmpty) ...[
                        SectionHeader(title: '${l10n.premium} · ${l10n.browse}'),
                        BookRail(books: data.rails.premium, onTap: _openBook),
                      ],
                      if (data.rails.newest.isNotEmpty) ...[
                        SectionHeader(title: l10n.newBooks),
                        BookRail(books: data.rails.newest, onTap: _openBook),
                      ],
                      if (data.rails.popular.isNotEmpty) ...[
                        SectionHeader(title: l10n.popularBooks),
                        BookRail(books: data.rails.popular, onTap: _openBook),
                      ],
                    ],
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

class _HomeData {
  const _HomeData({required this.rails, required this.continueItems, this.forYou = const []});

  final HomeRails rails;
  final List<LibraryItem> continueItems;
  final List<BookSummary> forYou;
}

class _ContinueCard extends ConsumerWidget {
  const _ContinueCard({required this.item});

  final LibraryItem item;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final locale = ref.watch(settingsProvider).locale;
    final percent = item.progressPercent.round();
    return SizedBox(
      width: 270,
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => context.push('/reader/${item.slug}'),
        child: InfoCard(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              SizedBox(width: 70, child: BookCover(url: item.covers.best, radius: 8)),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Text(item.displayTitle(locale), maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 4),
                    Text(item.author ?? '', maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
                    const Spacer(),
                    ProgressLine(value: item.progressPercent / 100),
                    const SizedBox(height: 6),
                    Text(
                      context.l10n.readingProgress(BnNumeral.convert(percent)),
                      style: Theme.of(context).textTheme.bodySmall?.copyWith(color: AppColors.primary),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
