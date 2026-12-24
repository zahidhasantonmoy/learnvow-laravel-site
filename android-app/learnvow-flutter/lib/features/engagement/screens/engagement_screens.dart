import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/bn_numeral.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../account/models/account_models.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../catalog/models/catalog_models.dart';
import '../data/engagement_repository.dart';

class WishlistScreen extends ConsumerStatefulWidget {
  const WishlistScreen({super.key});

  @override
  ConsumerState<WishlistScreen> createState() => _WishlistScreenState();
}

class _WishlistScreenState extends ConsumerState<WishlistScreen> {
  late Future<List<BookSummary>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(catalogRepositoryProvider).wishlist();
  }

  void _reload() => setState(() => _future = ref.read(catalogRepositoryProvider).wishlist());

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.wishlist)),
      body: FutureBuilder<List<BookSummary>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const SingleChildScrollView(child: LoadingList(count: 4));
          }
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final books = snapshot.data ?? const [];
          if (books.isEmpty) return AppEmptyView(title: context.l10n.wishlist, icon: Icons.favorite_border_rounded);
          return BookGrid(
            books: books,
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
            onTap: (book) => context.push('/books/${book.slug}').then((_) => _reload()),
          );
        },
      ),
    );
  }
}

class CollectionsScreen extends ConsumerStatefulWidget {
  const CollectionsScreen({super.key});

  @override
  ConsumerState<CollectionsScreen> createState() => _CollectionsScreenState();
}

class _CollectionsScreenState extends ConsumerState<CollectionsScreen> {
  late Future<List<CollectionModel>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).collections();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).collections());

  Future<void> _create() async {
    final name = TextEditingController();
    final description = TextEditingController();
    var isPublic = false;
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: Text(context.l10n.newCollection),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: name, decoration: InputDecoration(labelText: context.l10n.name)),
              const SizedBox(height: 8),
              TextField(controller: description, decoration: InputDecoration(labelText: context.l10n.description)),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(context.isBengali ? 'পাবলিক' : 'Public'),
                value: isPublic,
                onChanged: (value) => setDialogState(() => isPublic = value),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
            FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.create)),
          ],
        ),
      ),
    );
    if (ok == true && name.text.trim().isNotEmpty) {
      try {
        await ref.read(engagementRepositoryProvider).createCollection(
              name: name.text,
              description: description.text,
              isPublic: isPublic,
            );
        if (mounted) _reload();
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    name.dispose();
    description.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.collections)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _create,
        icon: const Icon(Icons.add_rounded),
        label: Text(context.l10n.newCollection),
      ),
      body: FutureBuilder<List<CollectionModel>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final items = snapshot.data ?? const [];
          if (items.isEmpty) return AppEmptyView(title: context.l10n.collections, icon: Icons.collections_bookmark_outlined);
          return ListView.separated(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
            itemCount: items.length,
            separatorBuilder: (_, __) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final collection = items[index];
              return InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: () => context.push('/collections/${collection.id}').then((_) => _reload()),
                child: InfoCard(
                  child: Row(
                    children: [
                      Icon(Icons.collections_bookmark_rounded, color: Theme.of(context).colorScheme.primary),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(collection.name, style: Theme.of(context).textTheme.titleMedium),
                            if (collection.description != null && collection.description!.isNotEmpty)
                              Text(collection.description!, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
                            Text('${collection.books.length} ${context.isBengali ? 'বই' : 'books'}', style: Theme.of(context).textTheme.bodySmall),
                          ],
                        ),
                      ),
                      const Icon(Icons.chevron_right_rounded),
                    ],
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class CollectionDetailScreen extends ConsumerStatefulWidget {
  const CollectionDetailScreen({super.key, required this.id});

  final int id;

  @override
  ConsumerState<CollectionDetailScreen> createState() => _CollectionDetailScreenState();
}

class _CollectionDetailScreenState extends ConsumerState<CollectionDetailScreen> {
  late Future<CollectionModel?> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).collection(widget.id);
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).collection(widget.id));

  Future<void> _edit(CollectionModel collection) async {
    final name = TextEditingController(text: collection.name);
    final description = TextEditingController(text: collection.description ?? '');
    var isPublic = collection.isPublic;
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: Text(context.l10n.edit),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: name, decoration: InputDecoration(labelText: context.l10n.name)),
              const SizedBox(height: 8),
              TextField(controller: description, decoration: InputDecoration(labelText: context.l10n.description)),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(context.isBengali ? 'পাবলিক' : 'Public'),
                value: isPublic,
                onChanged: (value) => setDialogState(() => isPublic = value),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
            FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.save)),
          ],
        ),
      ),
    );
    if (ok == true && name.text.trim().isNotEmpty) {
      try {
        await ref.read(engagementRepositoryProvider).updateCollection(
              collection.id,
              name: name.text,
              description: description.text,
              isPublic: isPublic,
            );
        if (mounted) _reload();
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    name.dispose();
    description.dispose();
  }

  Future<void> _deleteCollection() async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.delete),
        content: Text(context.l10n.deleteAccountWarning),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.delete)),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await ref.read(engagementRepositoryProvider).deleteCollection(widget.id);
      if (mounted) context.pop();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  Future<void> _addBook(CollectionModel collection) async {
    try {
      final books = await ref.read(catalogRepositoryProvider).browse(perPage: 48);
      if (!mounted) return;
      final existing = collection.books.map((b) => b.id).toSet();
      final candidates = books.items.where((b) => !existing.contains(b.id)).toList();
      final selected = await showModalBottomSheet<BookSummary>(
        context: context,
        isScrollControlled: true,
        builder: (sheetContext) => SafeArea(
          child: SizedBox(
            height: MediaQuery.of(context).size.height * 0.7,
            child: candidates.isEmpty
                ? Center(child: Text(context.l10n.emptyBooks))
                : ListView.builder(
                    itemCount: candidates.length,
                    itemBuilder: (context, index) {
                      final book = candidates[index];
                      return ListTile(
                        leading: SizedBox(width: 36, child: BookCover(covers: book.covers, radius: 4)),
                        title: Text(book.title, maxLines: 1, overflow: TextOverflow.ellipsis),
                        subtitle: Text(book.author?.penName ?? ''),
                        onTap: () => Navigator.pop(sheetContext, book),
                      );
                    },
                  ),
          ),
        ),
      );
      if (selected != null) {
        await ref.read(engagementRepositoryProvider).addBookToCollection(collection.id, selected.id);
        if (mounted) _reload();
      }
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  Future<void> _removeBook(int bookId) async {
    try {
      await ref.read(engagementRepositoryProvider).removeBookFromCollection(widget.id, bookId);
      if (mounted) _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  Future<void> _move(CollectionModel collection, int index, int delta) async {
    final target = index + delta;
    if (target < 0 || target >= collection.books.length) return;
    final ids = collection.books.map((b) => b.id).toList();
    final moved = ids.removeAt(index);
    ids.insert(target, moved);
    try {
      await ref.read(engagementRepositoryProvider).reorderCollection(collection.id, ids);
      if (mounted) _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.collections),
        actions: [
          FutureBuilder<CollectionModel?>(
            future: _future,
            builder: (context, snapshot) {
              final collection = snapshot.data;
              if (collection == null) return const SizedBox.shrink();
              return Row(
                children: [
                  IconButton(onPressed: () => _edit(collection), tooltip: l10n.edit, icon: const Icon(Icons.edit_outlined)),
                  IconButton(onPressed: _deleteCollection, tooltip: l10n.delete, icon: const Icon(Icons.delete_outline_rounded)),
                ],
              );
            },
          ),
        ],
      ),
      body: FutureBuilder<CollectionModel?>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final collection = snapshot.data;
          if (collection == null) return AppEmptyView(title: l10n.featureUnavailable);
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(collection.name, style: Theme.of(context).textTheme.headlineMedium),
                        if (collection.description != null && collection.description!.isNotEmpty)
                          Padding(padding: const EdgeInsets.only(top: 4), child: Text(collection.description!, style: Theme.of(context).textTheme.bodyMedium)),
                      ],
                    ),
                  ),
                  FilledButton.tonalIcon(
                    onPressed: () => _addBook(collection),
                    icon: const Icon(Icons.add_rounded),
                    label: Text(context.isBengali ? 'বই যোগ' : 'Add book'),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              if (collection.books.isEmpty)
                AppEmptyView(title: context.l10n.emptyBooks, icon: Icons.menu_book_outlined)
              else
                ...List.generate(collection.books.length, (index) {
                  final book = collection.books[index];
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: InfoCard(
                      padding: const EdgeInsets.all(10),
                      child: Row(
                        children: [
                          SizedBox(width: 48, child: BookCover(url: book.coverUrl, radius: 6)),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(book.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
                                if (book.author != null) Text(book.author!, style: Theme.of(context).textTheme.bodySmall),
                              ],
                            ),
                          ),
                          IconButton(onPressed: index == 0 ? null : () => _move(collection, index, -1), icon: const Icon(Icons.arrow_upward_rounded, size: 20)),
                          IconButton(onPressed: index == collection.books.length - 1 ? null : () => _move(collection, index, 1), icon: const Icon(Icons.arrow_downward_rounded, size: 20)),
                          IconButton(onPressed: () => _removeBook(book.id), tooltip: l10n.remove, icon: const Icon(Icons.close_rounded)),
                        ],
                      ),
                    ),
                  );
                }),
            ],
          );
        },
      ),
    );
  }
}

class StatsScreen extends ConsumerStatefulWidget {
  const StatsScreen({super.key});

  @override
  ConsumerState<StatsScreen> createState() => _StatsScreenState();
}

class _StatsScreenState extends ConsumerState<StatsScreen> {
  late Future<ReadingStatsData> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).readingStats();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).readingStats());

  Future<void> _editGoal(ReadingStatsData stats) async {
    final daily = TextEditingController(text: stats.dailyTarget.toString());
    final weekly = TextEditingController(text: stats.weeklyTarget.toString());
    final yearly = TextEditingController(text: stats.yearlyTarget.toString());
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.goals),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: daily, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: context.isBengali ? 'দৈনিক মিনিট' : 'Daily minutes')),
            const SizedBox(height: 8),
            TextField(controller: weekly, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: context.isBengali ? 'সাপ্তাহিক বই' : 'Weekly books')),
            const SizedBox(height: 8),
            TextField(controller: yearly, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: context.isBengali ? 'বার্ষিক বই' : 'Yearly books')),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.save)),
        ],
      ),
    );
    if (ok == true) {
      try {
        await ref.read(engagementRepositoryProvider).updateGoal(
              dailyMinutes: int.tryParse(daily.text) ?? stats.dailyTarget,
              weeklyBooks: int.tryParse(weekly.text) ?? stats.weeklyTarget,
              yearlyBooks: int.tryParse(yearly.text) ?? stats.yearlyTarget,
            );
        if (mounted) _reload();
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    daily.dispose();
    weekly.dispose();
    yearly.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.readingStats)),
      body: FutureBuilder<ReadingStatsData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final stats = snapshot.data!;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              Wrap(
                spacing: 12,
                runSpacing: 12,
                children: [
                  _StatTile(label: context.isBengali ? 'আজকের মিনিট' : 'Today minutes', value: BnNumeral.convert(stats.todayMinutes)),
                  _StatTile(label: context.isBengali ? 'বর্তমান স্ট্রিক' : 'Current streak', value: '${BnNumeral.convert(stats.currentStreakDays)} ${l10n.days}'),
                  _StatTile(label: context.isBengali ? 'মোট মিনিট' : 'Total minutes', value: BnNumeral.convert(stats.totalReadingMinutes)),
                  _StatTile(label: context.isBengali ? 'শুরু করা বই' : 'Books started', value: BnNumeral.convert(stats.booksStarted)),
                  _StatTile(label: context.isBengali ? 'সমাপ্ত বই' : 'Books completed', value: BnNumeral.convert(stats.booksCompleted)),
                  _StatTile(label: context.isBengali ? 'দীর্ঘ স্ট্রিক' : 'Longest streak', value: '${BnNumeral.convert(stats.longestStreakDays)} ${l10n.days}'),
                ],
              ),
              const SizedBox(height: 18),
              InfoCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(child: Text(l10n.goals, style: Theme.of(context).textTheme.titleLarge)),
                        TextButton(onPressed: () => _editGoal(stats), child: Text(l10n.edit)),
                      ],
                    ),
                    const SizedBox(height: 8),
                    ProgressLine(value: stats.dailyProgressPct / 100),
                    const SizedBox(height: 8),
                    Text(
                      context.isBengali
                          ? 'দৈনিক ${BnNumeral.convert(stats.dailyTarget)} মিনিট · সাপ্তাহিক ${BnNumeral.convert(stats.weeklyTarget)} বই · বার্ষিক ${BnNumeral.convert(stats.yearlyTarget)} বই'
                          : 'Daily ${stats.dailyTarget} min · Weekly ${stats.weeklyTarget} books · Yearly ${stats.yearlyTarget} books',
                      style: Theme.of(context).textTheme.bodyMedium,
                    ),
                  ],
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}

class _StatTile extends StatelessWidget {
  const _StatTile({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 160,
      child: InfoCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(value, style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: Theme.of(context).colorScheme.primary)),
            const SizedBox(height: 4),
            Text(label, style: Theme.of(context).textTheme.bodySmall),
          ],
        ),
      ),
    );
  }
}

class VocabularyScreen extends ConsumerStatefulWidget {
  const VocabularyScreen({super.key});

  @override
  ConsumerState<VocabularyScreen> createState() => _VocabularyScreenState();
}

class _VocabularyScreenState extends ConsumerState<VocabularyScreen> {
  late Future<List<VocabularyEntryModel>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).vocabulary();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).vocabulary());

  Future<void> _delete(int id) async {
    try {
      await ref.read(engagementRepositoryProvider).deleteVocabulary(id);
      if (mounted) _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.vocabulary),
        actions: [
          IconButton(
            tooltip: l10n.quiz,
            onPressed: () => context.push('/vocabulary/quiz'),
            icon: const Icon(Icons.style_rounded),
          ),
        ],
      ),
      body: FutureBuilder<List<VocabularyEntryModel>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final entries = snapshot.data ?? const [];
          if (entries.isEmpty) return AppEmptyView(title: l10n.vocabulary, icon: Icons.translate_rounded);
          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: entries.length,
            separatorBuilder: (_, __) => const SizedBox(height: 8),
            itemBuilder: (context, index) {
              final entry = entries[index];
              return InfoCard(
                padding: const EdgeInsets.all(12),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(entry.word, style: Theme.of(context).textTheme.titleMedium),
                          if (entry.pronunciation != null) Text(entry.pronunciation!, style: Theme.of(context).textTheme.bodySmall),
                          if (entry.meaningBn != null) Text(entry.meaningBn!, style: Theme.of(context).textTheme.bodyMedium),
                          if (entry.meaningEn != null) Text(entry.meaningEn!, style: Theme.of(context).textTheme.bodySmall),
                          if (entry.bookTitle != null) Text(entry.bookTitle!, style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                    ),
                    IconButton(onPressed: () => _delete(entry.id), tooltip: l10n.delete, icon: const Icon(Icons.delete_outline_rounded)),
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class QuizScreen extends ConsumerStatefulWidget {
  const QuizScreen({super.key});

  @override
  ConsumerState<QuizScreen> createState() => _QuizScreenState();
}

class _QuizScreenState extends ConsumerState<QuizScreen> {
  late Future<List<VocabularyEntryModel>> _future;
  int _index = 0;
  bool _revealed = false;
  bool _busy = false;
  int _known = 0;
  int _reviewed = 0;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).quizFlashcards();
  }

  Future<void> _answer(bool known) async {
    final cards = await _future;
    if (_index >= cards.length) return;
    setState(() => _busy = true);
    try {
      await ref.read(engagementRepositoryProvider).reviewFlashcard(cards[_index].id, known: known);
      if (!mounted) return;
      setState(() {
        _reviewed += 1;
        if (known) _known += 1;
        _index += 1;
        _revealed = false;
      });
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.quiz)),
      body: FutureBuilder<List<VocabularyEntryModel>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: () => setState(() => _future = ref.read(engagementRepositoryProvider).quizFlashcards()));
          }
          final cards = snapshot.data ?? const [];
          if (cards.isEmpty) return AppEmptyView(title: l10n.vocabulary, icon: Icons.style_rounded);
          if (_index >= cards.length) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(Icons.celebration_rounded, size: 64, color: AppColors.primary),
                    const SizedBox(height: 14),
                    Text(context.isBengali ? 'কুইজ শেষ!' : 'Quiz complete!', style: Theme.of(context).textTheme.headlineMedium),
                    const SizedBox(height: 8),
                    Text(
                      context.isBengali
                          ? '${BnNumeral.convert(_known)}/${BnNumeral.convert(_reviewed)} শব্দ আপনি জানেন'
                          : 'You knew $_known of $_reviewed words',
                      style: Theme.of(context).textTheme.bodyLarge,
                    ),
                    const SizedBox(height: 18),
                    FilledButton(onPressed: () => context.pop(), child: Text(l10n.done)),
                  ],
                ),
              ),
            );
          }
          final card = cards[_index];
          return Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                LinearProgressIndicator(value: (_index + 1) / cards.length),
                const SizedBox(height: 8),
                Text('${_index + 1} / ${cards.length}', style: Theme.of(context).textTheme.bodySmall),
                const Spacer(),
                InfoCard(
                  padding: const EdgeInsets.all(28),
                  child: Column(
                    children: [
                      Text(card.word, textAlign: TextAlign.center, style: Theme.of(context).textTheme.headlineLarge),
                      if (card.pronunciation != null) Text(card.pronunciation!, style: Theme.of(context).textTheme.bodySmall),
                      if (_revealed) ...[
                        const Divider(height: 28),
                        Text(card.meaningBn ?? card.meaningEn ?? '', textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodyLarge),
                      ] else ...[
                        const SizedBox(height: 20),
                        OutlinedButton(onPressed: () => setState(() => _revealed = true), child: Text(context.isBengali ? 'অর্থ দেখুন' : 'Show meaning')),
                      ],
                    ],
                  ),
                ),
                const Spacer(),
                if (_revealed)
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _busy ? null : () => _answer(false),
                          icon: const Icon(Icons.refresh_rounded),
                          label: Text(context.isBengali ? 'আবার দেখব' : 'Again'),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: FilledButton.icon(
                          onPressed: _busy ? null : () => _answer(true),
                          icon: const Icon(Icons.check_rounded),
                          label: Text(context.isBengali ? 'জানি' : 'Known'),
                        ),
                      ),
                    ],
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}

/// Authors this reader follows.
///
/// Follow/unfollow already worked on the author profile and `GET /me/following`
/// existed server-side, but nothing in the app ever listed them, so a reader
/// could follow an author and then never find or undo it.
class FollowingScreen extends ConsumerStatefulWidget {
  const FollowingScreen({super.key});

  @override
  ConsumerState<FollowingScreen> createState() => _FollowingScreenState();
}

class _FollowingScreenState extends ConsumerState<FollowingScreen> {
  late Future<List<Map<String, dynamic>>> _future;
  final Set<String> _busySlugs = <String>{};

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).following();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).following());

  Future<void> _unfollow(String slug, String name) async {
    setState(() => _busySlugs.add(slug));
    try {
      await ref.read(catalogRepositoryProvider).toggleFollow(slug);
      if (!mounted) return;
      showAppSnack(context, context.isBengali ? 'আনফলো করা হয়েছে: $name' : 'Unfollowed $name');
      _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busySlugs.remove(slug));
    }
  }

  @override
  Widget build(BuildContext context) {
    final bn = context.isBengali;
    return Scaffold(
      appBar: AppBar(title: Text(bn ? 'ফলো করা লেখক' : 'Authors you follow')),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final follows = snapshot.data ?? const <Map<String, dynamic>>[];
          if (follows.isEmpty) {
            return AppEmptyView(
              icon: Icons.person_outline_rounded,
              title: bn ? 'এখনো কাউকে ফলো করেননি' : 'You are not following anyone yet',
              subtitle: bn
                  ? 'লেখকের প্রোফাইল থেকে ফলো করলে নতুন বইয়ের খবর এখানে পাবেন।'
                  : 'Follow an author from their profile to see their new books here.',
            );
          }
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: follows.length,
              separatorBuilder: (_, __) => const SizedBox(height: 8),
              itemBuilder: (context, index) {
                final author = asMap(follows[index]['author']);
                final slug = author['slug']?.toString() ?? '';
                final penBn = author['pen_name']?.toString() ?? '';
                final penEn = author['pen_name_en']?.toString() ?? '';
                final name = (bn ? penBn : penEn).isNotEmpty
                    ? (bn ? penBn : penEn)
                    : (penBn.isNotEmpty ? penBn : penEn);
                final busy = _busySlugs.contains(slug);
                return InfoCard(
                  padding: const EdgeInsets.all(12),
                  child: Row(
                    children: [
                      const Icon(Icons.person_outline_rounded, color: AppColors.inkMuted),
                      const SizedBox(width: 10),
                      Expanded(
                        child: InkWell(
                          onTap: slug.isEmpty ? null : () => context.push('/authors/$slug'),
                          child: Padding(
                            padding: const EdgeInsets.symmetric(vertical: 10),
                            child: Text(
                              name.isEmpty ? (bn ? 'অজানা লেখক' : 'Unknown author') : name,
                              style: Theme.of(context).textTheme.bodyLarge,
                            ),
                          ),
                        ),
                      ),
                      TextButton(
                        onPressed: (busy || slug.isEmpty) ? null : () => _unfollow(slug, name),
                        child: Text(busy ? '...' : (bn ? 'আনফলো' : 'Unfollow')),
                      ),
                    ],
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}
