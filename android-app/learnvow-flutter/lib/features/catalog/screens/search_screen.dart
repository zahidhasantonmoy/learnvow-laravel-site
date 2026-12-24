import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/widgets/common.dart';
import '../data/catalog_repository.dart';
import '../models/catalog_models.dart';

class SearchScreen extends ConsumerStatefulWidget {
  const SearchScreen({super.key, this.initialQuery, this.initialCategory});

  final String? initialQuery;
  final String? initialCategory;

  @override
  ConsumerState<SearchScreen> createState() => _SearchScreenState();
}

class _SearchScreenState extends ConsumerState<SearchScreen> {
  late final TextEditingController _query;
  Timer? _debounce;
  final List<BookSummary> _items = [];
  List<CategoryModel> _categories = const [];
  String? _category;
  String? _filter;
  String _sort = 'popularity';
  String? _didYouMean;
  int _page = 1;
  int _lastPage = 1;
  bool _loading = true;
  bool _loadingMore = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _query = TextEditingController(text: widget.initialQuery ?? '');
    _category = widget.initialCategory;
    _loadCategories();
    _runSearch(reset: true);
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _query.dispose();
    super.dispose();
  }

  Future<void> _loadCategories() async {
    try {
      final categories = await ref.read(catalogRepositoryProvider).categories();
      if (mounted) setState(() => _categories = categories);
    } catch (_) {}
  }

  void _onQueryChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 450), () => _runSearch(reset: true));
  }

  Future<void> _runSearch({required bool reset}) async {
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
      final repository = ref.read(catalogRepositoryProvider);
      final nextPage = reset ? 1 : _page + 1;
      final text = _query.text.trim();
      final result = text.isEmpty
          ? await repository.browse(
              category: _category,
              filter: _filter,
              sort: _sort,
              page: nextPage,
            )
          : await repository.search(
              query: text,
              category: _category,
              filter: _filter,
              sort: _sort,
              page: nextPage,
            );
      if (!mounted) return;
      setState(() {
        _items.addAll(result.items);
        _page = result.currentPage;
        _lastPage = result.lastPage;
        _didYouMean = result.didYouMean;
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

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final locale = ref.watch(settingsProvider).locale;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.search)),
      body: Column(
        children: [
          const OfflineBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
            child: TextField(
              controller: _query,
              textInputAction: TextInputAction.search,
              onChanged: _onQueryChanged,
              onSubmitted: (_) => _runSearch(reset: true),
              decoration: InputDecoration(
                hintText: l10n.searchHint,
                prefixIcon: const Icon(Icons.search_rounded),
                suffixIcon: _query.text.isEmpty
                    ? null
                    : IconButton(
                        onPressed: () {
                          _query.clear();
                          _runSearch(reset: true);
                        },
                        icon: const Icon(Icons.close_rounded),
                      ),
              ),
            ),
          ),
          SizedBox(
            height: 46,
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              scrollDirection: Axis.horizontal,
              children: [
                _FilterPill(label: l10n.browse, selected: _category == null, onTap: () {
                  setState(() => _category = null);
                  _runSearch(reset: true);
                }),
                for (final category in _categories) ...[
                  const SizedBox(width: 8),
                  _FilterPill(
                    label: category.displayName(locale),
                    selected: _category == category.slug,
                    onTap: () {
                      setState(() => _category = _category == category.slug ? null : category.slug);
                      _runSearch(reset: true);
                    },
                  ),
                ],
              ],
            ),
          ),
          SizedBox(
            height: 46,
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              scrollDirection: Axis.horizontal,
              children: [
                _FilterPill(label: context.isBengali ? 'সব' : 'All', selected: _filter == null, onTap: () {
                  setState(() => _filter = null);
                  _runSearch(reset: true);
                }),
                const SizedBox(width: 8),
                _FilterPill(label: l10n.free, selected: _filter == 'free', onTap: () {
                  setState(() => _filter = 'free');
                  _runSearch(reset: true);
                }),
                const SizedBox(width: 8),
                _FilterPill(label: context.isBengali ? 'পেইড' : 'Paid', selected: _filter == 'paid', onTap: () {
                  setState(() => _filter = 'paid');
                  _runSearch(reset: true);
                }),
                const SizedBox(width: 8),
                _FilterPill(label: l10n.premium, selected: _filter == 'subscription', onTap: () {
                  setState(() => _filter = 'subscription');
                  _runSearch(reset: true);
                }),
                const SizedBox(width: 8),
                PopupMenuButton<String>(
                  tooltip: context.isBengali ? 'সাজান' : 'Sort',
                  initialValue: _sort,
                  onSelected: (value) {
                    setState(() => _sort = value);
                    _runSearch(reset: true);
                  },
                  itemBuilder: (context) => [
                    PopupMenuItem(value: 'popularity', child: Text(context.isBengali ? 'জনপ্রিয়তা' : 'Popularity')),
                    PopupMenuItem(value: 'newest', child: Text(context.isBengali ? 'নতুন' : 'Newest')),
                    PopupMenuItem(value: 'rating', child: Text(context.isBengali ? 'রেটিং' : 'Rating')),
                    PopupMenuItem(value: 'price_asc', child: Text(context.isBengali ? 'দাম: কম থেকে বেশি' : 'Price: low to high')),
                    PopupMenuItem(value: 'price_desc', child: Text(context.isBengali ? 'দাম: বেশি থেকে কম' : 'Price: high to low')),
                    PopupMenuItem(value: 'title_az', child: Text(context.isBengali ? 'নাম অনুসারে' : 'Title A-Z')),
                  ],
                  child: Center(
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.sort_rounded, size: 18),
                        const SizedBox(width: 6),
                        Text(context.isBengali ? 'সাজান' : 'Sort', style: Theme.of(context).textTheme.labelLarge),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 6),
          Expanded(child: _buildResults(locale)),
        ],
      ),
    );
  }

  Widget _buildResults(String locale) {
    if (_loading) return const SingleChildScrollView(child: LoadingList(count: 6));
    if (_error != null && _items.isEmpty) {
      return AppErrorView(message: _error!, onRetry: () => _runSearch(reset: true));
    }
    if (_items.isEmpty) {
      return AppEmptyView(
        title: context.l10n.noResults,
        icon: Icons.search_off_rounded,
        subtitle: _didYouMean == null
            ? null
            : (context.isBengali ? 'আপনি কি খুঁজছেন: $_didYouMean?' : 'Did you mean: $_didYouMean?'),
        action: _didYouMean == null
            ? null
            : OutlinedButton(
                onPressed: () {
                  _query.text = _didYouMean!;
                  _runSearch(reset: true);
                },
                child: Text(_didYouMean!),
              ),
      );
    }
    // A CustomScrollView, not a ListView wrapping a shrink-wrapped grid: results
    // accumulate page by page, so only the rows on screen should ever be built.
    return CustomScrollView(
      slivers: [
        BookGridSliver(
          books: _items,
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
          onTap: (book) => context.push('/books/${book.slug}'),
        ),
        SliverToBoxAdapter(
          child: _loadingMore
              ? const Padding(
                  padding: EdgeInsets.all(16),
                  child: Center(child: CircularProgressIndicator()),
                )
              : _page < _lastPage
                  ? Padding(
                      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                      child: OutlinedButton(
                        onPressed: () => _runSearch(reset: false),
                        child: Text(context.isBengali ? 'আরও দেখুন' : 'Load more'),
                      ),
                    )
                  : const SizedBox(height: 24),
        ),
      ],
    );
  }
}

class _FilterPill extends StatelessWidget {
  const _FilterPill({required this.label, required this.selected, required this.onTap});

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Center(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(999),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
          decoration: BoxDecoration(
            color: selected ? scheme.primaryContainer : scheme.surfaceContainerHighest,
            borderRadius: BorderRadius.circular(999),
            border: Border.all(color: selected ? scheme.primary : scheme.outlineVariant),
          ),
          child: Text(
            label,
            style: Theme.of(context).textTheme.labelMedium?.copyWith(
                  color: selected ? scheme.onPrimaryContainer : scheme.onSurface,
                ),
          ),
        ),
      ),
    );
  }
}
