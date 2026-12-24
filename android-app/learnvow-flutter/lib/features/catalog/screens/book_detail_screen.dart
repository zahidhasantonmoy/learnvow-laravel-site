import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/bn_numeral.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../account/data/account_repository.dart';
import '../../auth/data/session_controller.dart';
import '../../reader/data/offline_download_service.dart';
import '../data/catalog_repository.dart';
import '../models/catalog_models.dart';

class BookDetailScreen extends ConsumerStatefulWidget {
  const BookDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<BookDetailScreen> createState() => _BookDetailScreenState();
}

class _BookDetailScreenState extends ConsumerState<BookDetailScreen> {
  late Future<BookDetail> _future;
  bool _downloading = false;
  double _downloadProgress = 0;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<BookDetail> _load() => ref.read(catalogRepositoryProvider).book(widget.slug);

  Future<void> _reload() async {
    final future = _load();
    setState(() => _future = future);
    await future;
  }

  Future<void> _toggleWishlist() async {
    if (!ref.read(isLoggedInProvider)) {
      context.push('/login?redirect=${Uri.encodeComponent('/books/${widget.slug}')}');
      return;
    }
    try {
      final saved = await ref.read(catalogRepositoryProvider).toggleWishlist(widget.slug);
      if (mounted) {
        showAppSnack(context, saved ? context.l10n.addToWishlist : context.l10n.removed);
      }
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  Future<void> _download(BookDetail detail) async {
    if (!ref.read(isLoggedInProvider)) {
      context.push('/login?redirect=${Uri.encodeComponent('/books/${widget.slug}')}');
      return;
    }
    setState(() {
      _downloading = true;
      _downloadProgress = 0;
    });
    try {
      await ref.read(offlineDownloadServiceProvider).downloadBook(
            detail,
            onProgress: (progress) {
              if (mounted) setState(() => _downloadProgress = progress);
            },
          );
      if (mounted) showAppSnack(context, context.l10n.downloadReady);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _downloading = false);
    }
  }

  Future<void> _share(BookDetail detail) async {
    await shareLink(
      'https://vynixcore.top/books/${detail.slug}',
      text: detail.displayTitle(ref.read(settingsProvider).locale),
    );
  }

  Future<void> _writeReview() async {
    if (!ref.read(isLoggedInProvider)) {
      context.push('/login?redirect=${Uri.encodeComponent('/books/${widget.slug}')}');
      return;
    }
    final rating = ValueNotifier<int>(5);
    final title = TextEditingController();
    final body = TextEditingController();
    final submitted = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.writeReview),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ValueListenableBuilder<int>(
                valueListenable: rating,
                builder: (context, value, _) => Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: List.generate(
                    5,
                    (index) => IconButton(
                      onPressed: () => rating.value = index + 1,
                      icon: Icon(
                        index < value ? Icons.star_rounded : Icons.star_border_rounded,
                        color: AppColors.warning,
                      ),
                    ),
                  ),
                ),
              ),
              TextField(controller: title, decoration: InputDecoration(labelText: context.l10n.subject)),
              const SizedBox(height: 10),
              TextField(controller: body, maxLines: 4, decoration: InputDecoration(labelText: context.l10n.reviews)),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.submit)),
        ],
      ),
    );
    if (submitted == true) {
      try {
        await ref.read(catalogRepositoryProvider).submitReview(
              slug: widget.slug,
              rating: rating.value,
              title: title.text,
              body: body.text,
            );
        if (!mounted) return;
        showAppSnack(context, context.l10n.success);
        await _reload();
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    rating.dispose();
    title.dispose();
    body.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(
        title: Text(context.isBengali ? 'বইয়ের বিবরণ' : 'Book details'),
        actions: [
          IconButton(onPressed: _toggleWishlist, tooltip: l10n.wishlist, icon: const Icon(Icons.favorite_border_rounded)),
        ],
      ),
      body: FutureBuilder<BookDetail>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final detail = snapshot.data!;
          return _buildDetail(context, ref, detail);
        },
      ),
    );
  }

  Widget _buildDetail(BuildContext context, WidgetRef ref, BookDetail detail) {
    final l10n = context.l10n;
    final settings = ref.watch(settingsProvider);
    final config = ref.watch(appConfigProvider);
    final user = ref.watch(currentUserProvider);
    final premium = user?.isPremium ?? false;
    final book = detail.summary;
    final cta = detail.cta;
    final locale = settings.locale;
    final authorName = book.author?.displayName(locale) ?? '';
    final description = detail.displayDescription(locale);
    final bool canRead = cta.canRead;
    final bool showSample = !canRead && cta.sampleAvailable;
    final bool direct = config.isDirect;

    return Column(
      children: [
        Expanded(
          child: RefreshIndicator(
            onRefresh: _reload,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
              children: [
                Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 190),
                    child: BookCover(url: book.covers.detail ?? book.covers.best, radius: 14),
                  ),
                ),
                const SizedBox(height: 18),
                Text(
                  book.displayTitle(locale),
                  textAlign: TextAlign.center,
                  style: Theme.of(context).textTheme.headlineMedium?.copyWith(fontFamily: 'NotoSerifBengali'),
                ),
                if (detail.subtitle != null && detail.subtitle!.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text(detail.subtitle!, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: AppColors.inkMuted)),
                ],
                const SizedBox(height: 10),
                if (book.author != null)
                  Center(
                    child: TextButton(
                      onPressed: () => context.push('/authors/${book.author!.slug}'),
                      child: Text(authorName, style: Theme.of(context).textTheme.titleMedium),
                    ),
                  ),
                Wrap(
                  alignment: WrapAlignment.center,
                  spacing: 8,
                  runSpacing: 8,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    if (book.ratingAvg != null && book.ratingCount > 0)
                      _MetaChip(
                        icon: Icons.star_rounded,
                        label: '${BnNumeral.convert(book.ratingAvg!.toStringAsFixed(1))}/৫ · ${BnNumeral.convert(book.ratingCount)}',
                      ),
                    if (book.pageCount != null && book.pageCount! > 0)
                      _MetaChip(icon: Icons.description_outlined, label: l10n.pageCount(BnNumeral.convert(book.pageCount!))),
                    if (book.hasAudiobook) _MetaChip(icon: Icons.headphones_rounded, label: l10n.audio),
                    if (book.category != null) _MetaChip(icon: Icons.category_outlined, label: book.category!.displayName(locale)),
                  ],
                ),
                const SizedBox(height: 12),
                Center(
                  child: Text(
                    book.isDrmFree ? l10n.free : moneyText(context, book.pricePoisha, bengaliNumerals: settings.bengaliNumerals),
                    style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: Theme.of(context).colorScheme.primary),
                  ),
                ),
                const SizedBox(height: 16),
                if (_downloading) ...[
                  ProgressLine(value: _downloadProgress),
                  const SizedBox(height: 6),
                  Text(l10n.downloadStarted, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodySmall),
                  const SizedBox(height: 12),
                ],
                if (cta.mode == 'blocked' || user?.isBlocked == true)
                  InfoCard(
                    color: AppColors.errorBg,
                    child: Text(l10n.accountBlocked, style: const TextStyle(color: AppColors.error)),
                  )
                else ...[
                  if (canRead) ...[
                    FilledButton.icon(
                      onPressed: () => context.push('/reader/${book.slug}'),
                      icon: const Icon(Icons.menu_book_rounded),
                      label: Text(l10n.readNow),
                    ),
                    if (book.hasAudiobook) ...[
                      const SizedBox(height: 10),
                      OutlinedButton.icon(
                        onPressed: () => context.push('/audiobook/${book.slug}'),
                        icon: const Icon(Icons.headphones_rounded),
                        label: Text(l10n.listen),
                      ),
                    ],
                    const SizedBox(height: 10),
                    OutlinedButton.icon(
                      onPressed: _downloading ? null : () => _download(detail),
                      icon: const Icon(Icons.download_for_offline_outlined),
                      label: Text(l10n.download),
                    ),
                  ] else if (showSample) ...[
                    FilledButton.icon(
                      onPressed: () => context.push('/reader/${book.slug}'),
                      icon: const Icon(Icons.chrome_reader_mode_outlined),
                      label: Text('${l10n.readNow} · ${l10n.sample}'),
                    ),
                    if (book.hasAudiobook) ...[
                      const SizedBox(height: 10),
                      OutlinedButton.icon(
                        onPressed: () => context.push('/audiobook/${book.slug}'),
                        icon: const Icon(Icons.headphones_rounded),
                        label: Text(l10n.listen),
                      ),
                    ],
                  ],
                  if (!direct && cta.showBuy) ...[
                    const SizedBox(height: 12),
                    InfoCard(
                      color: Theme.of(context).colorScheme.primaryContainer,
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(Icons.info_outline_rounded, color: Theme.of(context).colorScheme.onPrimaryContainer),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(l10n.playFlavorTitle, style: Theme.of(context).textTheme.titleMedium?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer)),
                                const SizedBox(height: 4),
                                Text(l10n.playFlavorBody, style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer)),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                  if (direct && (cta.showBuy || cta.showPremium)) ...[
                    const SizedBox(height: 12),
                    if (cta.showBuy)
                      FilledButton.icon(
                        onPressed: () {
                          if (user == null) {
                            context.push('/login?redirect=${Uri.encodeComponent('/books/${book.slug}')}');
                          } else {
                            context.push('/checkout?type=book&slug=${book.slug}');
                          }
                        },
                        icon: const Icon(Icons.shopping_bag_outlined),
                        label: Text(l10n.buyNow),
                      ),
                    if (cta.showPremium && !premium) ...[
                      const SizedBox(height: 10),
                      InkWell(
                        borderRadius: BorderRadius.circular(14),
                        onTap: () => context.push('/subscription'),
                        child: InfoCard(
                          color: Theme.of(context).colorScheme.secondaryContainer,
                          child: Row(
                            children: [
                              Icon(Icons.workspace_premium_rounded, color: Theme.of(context).colorScheme.onSecondaryContainer),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(l10n.includedInPremium, style: Theme.of(context).textTheme.titleMedium?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer)),
                                    Text(l10n.premiumSubtitle, style: Theme.of(context).textTheme.bodySmall?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer)),
                                  ],
                                ),
                              ),
                              const Icon(Icons.chevron_right_rounded),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ],
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      if (direct && cta.showGift)
                        OutlinedButton.icon(
                          onPressed: () {
                            if (user == null) {
                              context.push('/login?redirect=${Uri.encodeComponent('/books/${book.slug}')}');
                            } else {
                              context.push('/gifts?slug=${book.slug}');
                            }
                          },
                          icon: const Icon(Icons.card_giftcard_rounded),
                          label: Text(l10n.giftBook),
                        ),
                      OutlinedButton.icon(
                        onPressed: () => _share(detail),
                        icon: const Icon(Icons.share_outlined),
                        label: Text(l10n.share),
                      ),
                      if (user != null)
                        TextButton.icon(
                          onPressed: () => context.push('/report?slug=${book.slug}'),
                          icon: const Icon(Icons.flag_outlined),
                          label: Text(l10n.report),
                        ),
                    ],
                  ),
                  if (direct && (detail.printBdPod || detail.printPdf)) ...[
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        if (detail.printBdPod)
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed: () => context.push('/print-orders?slug=${book.slug}&kind=pod'),
                              icon: const Icon(Icons.local_shipping_outlined),
                              label: Text(l10n.printOrder),
                            ),
                          ),
                        if (detail.printBdPod && detail.printPdf) const SizedBox(width: 8),
                        if (detail.printPdf)
                          Expanded(
                            child: OutlinedButton.icon(
                              onPressed: () => context.push('/print-orders?slug=${book.slug}&kind=pdf'),
                              icon: const Icon(Icons.picture_as_pdf_outlined),
                              label: Text(l10n.printPdf),
                            ),
                          ),
                      ],
                    ),
                  ],
                ],
                if (description.isNotEmpty) ...[
                  const SizedBox(height: 24),
                  Text(l10n.description, style: Theme.of(context).textTheme.titleLarge),
                  const SizedBox(height: 8),
                  Text(description, style: Theme.of(context).textTheme.bodyLarge),
                ],
                if (detail.sampleExcerpt != null && detail.sampleExcerpt!.isNotEmpty) ...[
                  const SizedBox(height: 20),
                  InfoCard(
                    color: Theme.of(context).colorScheme.surfaceContainerHighest,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(l10n.sample, style: Theme.of(context).textTheme.titleMedium),
                        const SizedBox(height: 8),
                        Text(detail.sampleExcerpt!, style: Theme.of(context).textTheme.bodyLarge?.copyWith(fontFamily: 'NotoSerifBengali')),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 24),
                Row(
                  children: [
                    Expanded(child: Text(l10n.reviews, style: Theme.of(context).textTheme.titleLarge)),
                    TextButton.icon(
                      onPressed: _writeReview,
                      icon: const Icon(Icons.rate_review_outlined),
                      label: Text(l10n.writeReview),
                    ),
                  ],
                ),
                if (detail.reviews.isEmpty)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    child: Text(context.isBengali ? 'এখনো কোনো রিভিউ নেই।' : 'No reviews yet.', style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: AppColors.inkMuted)),
                  )
                else
                  ...detail.reviews.map(
                    (review) => Padding(
                      padding: const EdgeInsets.only(bottom: 10),
                      child: InfoCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(child: Text(review.authorName ?? '', style: Theme.of(context).textTheme.titleMedium)),
                                Text('★ ${BnNumeral.convert(review.rating)}', style: const TextStyle(color: AppColors.warning)),
                              ],
                            ),
                            if (review.title != null && review.title!.isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(review.title!, style: Theme.of(context).textTheme.labelLarge),
                            ],
                            if (review.body != null && review.body!.isNotEmpty) ...[
                              const SizedBox(height: 4),
                              Text(review.body!, style: Theme.of(context).textTheme.bodyMedium),
                            ],
                            if (review.authorReply != null && review.authorReply!.isNotEmpty) ...[
                              const SizedBox(height: 8),
                              Text('${l10n.author}: ${review.authorReply}', style: Theme.of(context).textTheme.bodySmall),
                            ],
                          ],
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

class _MetaChip extends StatelessWidget {
  const _MetaChip({required this.icon, required this.label});

  final IconData icon;
  final String label;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.surfaceContainerHighest,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 15, color: AppColors.inkMuted),
            const SizedBox(width: 5),
            Text(label, style: Theme.of(context).textTheme.bodySmall),
          ],
        ),
      ),
    );
  }
}
