import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/widgets/common.dart';
import '../../auth/data/session_controller.dart';
import '../data/catalog_repository.dart';
import '../models/catalog_models.dart';

class AuthorScreen extends ConsumerStatefulWidget {
  const AuthorScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<AuthorScreen> createState() => _AuthorScreenState();
}

class _AuthorScreenState extends ConsumerState<AuthorScreen> {
  late Future<AuthorSummary> _future;
  bool _following = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(catalogRepositoryProvider).author(widget.slug);
  }

  void _reload() {
    setState(() => _future = ref.read(catalogRepositoryProvider).author(widget.slug));
  }

  Future<void> _follow() async {
    if (!ref.read(isLoggedInProvider)) {
      context.push('/login?redirect=${Uri.encodeComponent('/authors/${widget.slug}')}');
      return;
    }
    try {
      final following = await ref.read(catalogRepositoryProvider).toggleFollow(widget.slug);
      if (mounted) setState(() => _following = following);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final locale = ref.watch(settingsProvider).locale;
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.author)),
      body: FutureBuilder<AuthorSummary>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final author = snapshot.data!;
          final bio = locale == 'bn' ? (author.bio ?? author.bioEn) : (author.bioEn ?? author.bio);
          return CustomScrollView(
            slivers: [
              SliverList.list(children: [
                Padding(
                  padding: const EdgeInsets.all(18),
                  child: Column(
                    children: [
                      CircleAvatar(
                        radius: 40,
                        backgroundColor: Theme.of(context).colorScheme.primaryContainer,
                        child: Text(
                          author.displayName(locale).isEmpty ? 'L' : author.displayName(locale).characters.first,
                          style: Theme.of(context).textTheme.headlineLarge?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer),
                        ),
                      ),
                      const SizedBox(height: 10),
                      Text(author.displayName(locale), style: Theme.of(context).textTheme.headlineMedium, textAlign: TextAlign.center),
                      if (author.followersCount != null) ...[
                        const SizedBox(height: 4),
                        Text(
                          context.isBengali ? '${author.followersCount} জন অনুসরণ করছেন' : '${author.followersCount} followers',
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      ],
                      const SizedBox(height: 10),
                      OutlinedButton.icon(
                        onPressed: _follow,
                        icon: Icon(_following ? Icons.check_rounded : Icons.person_add_alt_1_rounded),
                        label: Text(_following ? (context.isBengali ? 'অনুসরণ করছেন' : 'Following') : (context.isBengali ? 'অনুসরণ করুন' : 'Follow')),
                      ),
                    ],
                  ),
                ),
                if (bio != null && bio.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
                    child: InfoCard(child: Text(bio, style: Theme.of(context).textTheme.bodyLarge)),
                  ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 10, 16, 4),
                  child: Text(context.l10n.browse, style: Theme.of(context).textTheme.titleLarge),
                ),
                if (author.books.isEmpty) AppEmptyView(title: context.l10n.emptyBooks),
              ]),
              if (author.books.isNotEmpty)
                BookGridSliver(
                  books: author.books,
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
                  onTap: (book) => context.push('/books/${book.slug}'),
                ),
            ],
          );
        },
      ),
    );
  }
}

class SeriesScreen extends ConsumerStatefulWidget {
  const SeriesScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<SeriesScreen> createState() => _SeriesScreenState();
}

class _SeriesScreenState extends ConsumerState<SeriesScreen> {
  late Future<SeriesDetail> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(catalogRepositoryProvider).series(widget.slug);
  }

  void _reload() {
    setState(() => _future = ref.read(catalogRepositoryProvider).series(widget.slug));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.series)),
      body: FutureBuilder<SeriesDetail>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final series = snapshot.data!;
          if (series.books.isEmpty) {
            return AppEmptyView(title: context.l10n.emptyBooks);
          }
          return CustomScrollView(
            slivers: [
              SliverToBoxAdapter(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Text(series.name, style: Theme.of(context).textTheme.headlineMedium),
                ),
              ),
              BookGridSliver(
                books: series.books,
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 28),
                onTap: (book) => context.push('/books/${book.slug}'),
              ),
            ],
          );
        },
      ),
    );
  }
}
