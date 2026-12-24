import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../features/auth/models/user_profile.dart';
import '../../features/catalog/models/catalog_models.dart';
import '../l10n/bn_numeral.dart';
import '../l10n/l10n.dart';
import '../l10n/money_formatter.dart';
import '../network/api_exception.dart';
import '../services/connectivity_provider.dart';
import '../storage/app_settings.dart';
import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

void showAppSnack(BuildContext context, String message, {bool error = false}) {
  if (!context.mounted) return;
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(
      SnackBar(
        backgroundColor: error ? AppColors.error : null,
        content: Text(message),
      ),
    );
}

String friendlyError(BuildContext context, Object error) {
  final l10n = context.l10n;
  if (error is ApiException) {
    if (error.isDeviceLimit) return l10n.deviceLimit;
    if (error.isNetwork) return l10n.noInternet;
    if (error.statusCode == 401) return l10n.sessionExpired;
    if (error.statusCode == 403 && error.statusCode != null && error.errorCode == 'account_blocked') {
      return l10n.accountBlocked;
    }
    if (error.message.trim().isNotEmpty) return error.message;
  }
  return l10n.errorGeneric;
}

String moneyText(BuildContext context, int poisha, {bool? bengaliNumerals}) {
  return MoneyFormatter.formatPoisha(
    poisha,
    bengaliNumerals: context.isBengali && (bengaliNumerals ?? NumeralPreference.bengali),
  );
}

String digitsText(BuildContext context, Object value, {bool? bengaliNumerals}) {
  return context.isBengali && (bengaliNumerals ?? NumeralPreference.bengali)
      ? BnNumeral.convert(value)
      : value.toString();
}

class LogoMark extends StatelessWidget {
  const LogoMark({super.key, this.size = 40, this.color});

  final double size;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final paintColor = color ?? Theme.of(context).colorScheme.primary;
    return SizedBox(
      width: size,
      height: size,
      child: CustomPaint(painter: _LogoPainter(paintColor)),
    );
  }
}

class _LogoPainter extends CustomPainter {
  _LogoPainter(this.color);

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.fill;
    final w = size.width;
    final h = size.height;
    final leftPage = Path()
      ..moveTo(w * 0.10, h * 0.22)
      ..lineTo(w * 0.46, h * 0.32)
      ..lineTo(w * 0.46, h * 0.82)
      ..lineTo(w * 0.10, h * 0.68)
      ..close();
    final rightPage = Path()
      ..moveTo(w * 0.90, h * 0.22)
      ..lineTo(w * 0.54, h * 0.32)
      ..lineTo(w * 0.54, h * 0.82)
      ..lineTo(w * 0.90, h * 0.68)
      ..close();
    canvas.drawPath(leftPage, paint);
    canvas.drawPath(rightPage, paint);
  }

  @override
  bool shouldRepaint(covariant _LogoPainter oldDelegate) => oldDelegate.color != color;
}

class AppLogo extends StatelessWidget {
  const AppLogo({super.key, this.compact = false, this.light = false});

  final bool compact;
  final bool light;

  @override
  Widget build(BuildContext context) {
    final ink = light ? Colors.white : Theme.of(context).colorScheme.onSurface;
    final primary = light ? AppColors.darkPrimary : Theme.of(context).colorScheme.primary;
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        LogoMark(size: compact ? 30 : 38, color: primary),
        const SizedBox(width: 10),
        Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              context.l10n.appName,
              style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    color: ink,
                    fontWeight: FontWeight.w700,
                    letterSpacing: -0.3,
                    height: 1.05,
                  ),
            ),
            if (!compact)
              Text(
                context.l10n.tagline,
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      color: light ? const Color(0xFF93A6B8) : AppColors.inkMuted,
                      height: 1.1,
                    ),
              ),
          ],
        ),
      ],
    );
  }
}

class SectionHeader extends StatelessWidget {
  const SectionHeader({super.key, required this.title, this.actionLabel, this.onAction});

  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 20, 8, 8),
      child: Row(
        children: [
          Expanded(
            child: Text(
              title,
              style: Theme.of(context).textTheme.titleLarge,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ),
          if (actionLabel != null && onAction != null)
            TextButton(onPressed: onAction, child: Text(actionLabel!)),
        ],
      ),
    );
  }
}

class AppErrorView extends StatelessWidget {
  const AppErrorView({super.key, required this.message, this.onRetry, this.compact = false});

  final String message;
  final VoidCallback? onRetry;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: EdgeInsets.all(compact ? 16 : 28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.cloud_off_rounded, size: compact ? 34 : 48, color: AppColors.inkMuted),
            const SizedBox(height: 12),
            Text(
              message,
              textAlign: TextAlign.center,
              style: Theme.of(context).textTheme.bodyLarge,
            ),
            if (onRetry != null) ...[
              const SizedBox(height: 16),
              OutlinedButton.icon(
                onPressed: onRetry,
                icon: const Icon(Icons.refresh_rounded),
                label: Text(context.l10n.retry),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class AppEmptyView extends StatelessWidget {
  const AppEmptyView({super.key, required this.title, this.subtitle, this.icon, this.action});

  final String title;
  final String? subtitle;
  final IconData? icon;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon ?? Icons.menu_book_outlined, size: 52, color: AppColors.inkMuted),
            const SizedBox(height: 14),
            Text(title, textAlign: TextAlign.center, style: Theme.of(context).textTheme.titleLarge),
            if (subtitle != null) ...[
              const SizedBox(height: 8),
              Text(
                subtitle!,
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: AppColors.inkMuted),
              ),
            ],
            if (action != null) ...[const SizedBox(height: 18), action!],
          ],
        ),
      ),
    );
  }
}

class LoadingList extends StatelessWidget {
  const LoadingList({super.key, this.count = 6});

  final int count;

  @override
  Widget build(BuildContext context) {
    final color = Theme.of(context).colorScheme.surfaceContainerHighest;
    return GridView.builder(
      padding: const EdgeInsets.all(16),
      physics: const NeverScrollableScrollPhysics(),
      shrinkWrap: true,
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 2,
        crossAxisSpacing: 12,
        mainAxisSpacing: 16,
        childAspectRatio: 0.52,
      ),
      itemCount: count,
      itemBuilder: (context, index) => Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          AspectRatio(
            aspectRatio: 2 / 3,
            child: DecoratedBox(
              decoration: BoxDecoration(
                color: color,
                borderRadius: BorderRadius.circular(10),
              ),
            ),
          ),
          const SizedBox(height: 8),
          Container(height: 14, width: 110, color: color),
          const SizedBox(height: 6),
          Container(height: 11, width: 70, color: color),
        ],
      ),
    );
  }
}

class OfflineBanner extends ConsumerWidget {
  const OfflineBanner({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final offline = isOfflineResults(ref.watch(connectivityProvider).value);
    if (!offline) return const SizedBox.shrink();
    return Material(
      color: AppColors.warningBg,
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
          child: Row(
            children: [
              const Icon(Icons.wifi_off_rounded, size: 18, color: AppColors.warning),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  context.l10n.noInternet,
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(color: AppColors.warning),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class StatusChips extends StatelessWidget {
  const StatusChips({super.key, required this.user});

  final UserProfile user;

  @override
  Widget build(BuildContext context) {
    String roleLabel(String role) {
      switch (role) {
        case 'author':
          return context.isBengali ? 'লেখক' : 'Author';
        case 'admin':
          return context.isBengali ? 'অ্যাডমিন' : 'Admin';
        case 'super-admin':
          return context.isBengali ? 'সুপার অ্যাডমিন' : 'Super Admin';
        case 'support':
          return context.isBengali ? 'সাপোর্ট' : 'Support';
        case 'print-partner':
          return context.isBengali ? 'প্রিন্ট পার্টনার' : 'Print Partner';
        default:
          return context.isBengali ? 'পাঠক' : 'Reader';
      }
    }

    final plan = user.isPremium
        ? context.l10n.premium
        : (context.isBengali ? 'ফ্রি' : 'Free');
    final status = switch (user.status) {
      'trial' => context.isBengali ? 'ট্রায়াল' : 'Trial',
      'grace' => context.isBengali ? 'গ্রেস' : 'Grace',
      'suspended' => context.isBengali ? 'স্থগিত' : 'Suspended',
      'banned' => context.isBengali ? 'নিষিদ্ধ' : 'Banned',
      'pending-approval' => context.isBengali ? 'অনুমোদনের অপেক্ষায়' : 'Pending approval',
      _ => context.isBengali ? 'সক্রিয়' : 'Active',
    };
    return Wrap(
      spacing: 8,
      runSpacing: 6,
      children: [
        _Chip(label: '${context.l10n.roleLabel}: ${roleLabel(user.primaryRole)}'),
        _Chip(label: '${context.l10n.planLabel}: $plan', highlight: user.isPremium),
        _Chip(label: '${context.l10n.statusLabel}: $status'),
      ],
    );
  }
}

class _Chip extends StatelessWidget {
  const _Chip({required this.label, this.highlight = false});

  final String label;
  final bool highlight;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: highlight ? scheme.secondaryContainer : scheme.surfaceContainerHighest,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: scheme.outlineVariant),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        child: Text(
          label,
          style: Theme.of(context).textTheme.labelMedium?.copyWith(
                color: highlight ? scheme.onSecondaryContainer : scheme.onSurface,
              ),
        ),
      ),
    );
  }
}

/// A 2:3 book cover that decodes at the size it is actually drawn at.
///
/// Flutter decodes an image to its full pixel size unless told otherwise, and a decoded
/// bitmap costs width * height * 4 bytes of RAM however small it is painted. A 360x540
/// "card" cover is 777 KB decoded and a 720x1080 "detail" cover is 3.1 MB, so a grid of
/// twenty covers could hold tens of megabytes of bitmaps for thumbnails a few dozen pixels
/// wide. On a 1-2 GB phone that means constant GC and dropped frames while scrolling.
///
/// LayoutBuilder reports the width this cover will occupy, which is then used both to pick
/// the smallest adequate variant from [covers] (saving download bytes on slow data) and to
/// cap the decode via memCacheWidth / cacheWidth (saving RAM and decode time). The painted
/// result does not change: the cap is the physical pixel width, so the cover is still
/// pixel-exact at the device's own resolution.
class BookCover extends StatelessWidget {
  const BookCover({
    super.key,
    this.url,
    this.covers,
    this.localPath,
    this.radius = 10,
    this.fit = BoxFit.cover,
  });

  final String? url;

  /// Every published size. When given, the smallest variant that still covers the
  /// measured width is preferred over [url].
  final CoverSet? covers;

  final String? localPath;
  final double radius;
  final BoxFit fit;

  /// The widest cover we ever need: the book-detail hero on a large tablet.
  static const int _maxDecodeWidth = 1080;

  /// Below this there is nothing left to save, and clamping avoids a degenerate decode.
  static const int _minDecodeWidth = 48;

  /// Physical pixels this cover is painted into, or null when the width is unbounded,
  /// where capping the decode could visibly soften the image.
  int? _decodeWidth(BuildContext context, double maxWidth) {
    if (!maxWidth.isFinite || maxWidth <= 0) {
      return null;
    }
    final ratio = MediaQuery.maybeDevicePixelRatioOf(context) ?? 1.0;

    return (maxWidth * ratio).round().clamp(_minDecodeWidth, _maxDecodeWidth);
  }

  /// Server-side conversion widths, from Book::registerMediaConversions().
  static const int _thumbWidth = 180;
  static const int _cardWidth = 360;

  /// How far a variant may be stretched before the next size up is worth its bytes.
  ///
  /// A cover is a photograph at a fixed 2:3 ratio, where a stretch of this much is not
  /// visible, and the next variant up is roughly four times the file. Without the
  /// allowance a two-column grid on a 3x screen needs 496 px a card and so would pull the
  /// 720 px `detail` for every tile — about a megabyte more per screen of results, paid
  /// for on metered data, to sharpen something nobody can see.
  static const double _upscaleAllowance = 1.5;

  /// The smallest published variant with enough pixels for [decodeWidth].
  String? _bestUrl(int? decodeWidth) {
    final set = covers;
    if (set == null) {
      return url;
    }
    if (decodeWidth == null) {
      return set.detail ?? set.card ?? set.thumb ?? url;
    }
    if (decodeWidth <= _thumbWidth * _upscaleAllowance && set.thumb != null) {
      return set.thumb;
    }
    if (decodeWidth <= _cardWidth * _upscaleAllowance && set.card != null) {
      return set.card;
    }

    return set.detail ?? set.card ?? set.thumb ?? url;
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;

    return ClipRRect(
      borderRadius: BorderRadius.circular(radius),
      child: AspectRatio(
        aspectRatio: 2 / 3,
        child: LayoutBuilder(
          builder: (context, constraints) {
            final decodeWidth = _decodeWidth(context, constraints.maxWidth);

            if (localPath != null && localPath!.isNotEmpty) {
              return Image.file(
                File(localPath!),
                fit: fit,
                cacheWidth: decodeWidth,
                filterQuality: FilterQuality.low,
                errorBuilder: (_, __, ___) => _fallback(context),
              );
            }

            final imageUrl = _bestUrl(decodeWidth);
            if (imageUrl == null || imageUrl.isEmpty) {
              return _fallback(context);
            }

            return CachedNetworkImage(
              imageUrl: imageUrl,
              fit: fit,
              memCacheWidth: decodeWidth,
              maxWidthDiskCache: _maxDecodeWidth,
              filterQuality: FilterQuality.low,
              fadeInDuration: const Duration(milliseconds: 150),
              placeholder: (_, __) => ColoredBox(color: scheme.surfaceContainerHighest),
              errorWidget: (_, __, ___) => _fallback(context),
            );
          },
        ),
      ),
    );
  }

  Widget _fallback(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return ColoredBox(
      color: scheme.primaryContainer,
      child: Center(
        child: Icon(Icons.menu_book_rounded, color: scheme.onPrimaryContainer, size: 34),
      ),
    );
  }
}

class BookCard extends ConsumerWidget {
  const BookCard({super.key, required this.book, required this.onTap});

  final BookSummary book;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final settings = ref.watch(settingsProvider);
    final theme = Theme.of(context);
    final price = book.isFree || book.isPublicDomain
        ? l10n.free
        : moneyText(context, book.pricePoisha, bengaliNumerals: settings.bengaliNumerals);
    return Semantics(
      button: true,
      label: book.displayTitle(settings.locale),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            Stack(
              children: [
                BookCover(covers: book.covers),
                if (book.isFree || book.isPublicDomain)
                  Positioned(
                    top: 6,
                    left: 6,
                    child: _Badge(label: l10n.free),
                  )
                else if (book.isSubscriptionIncluded)
                  Positioned(
                    top: 6,
                    left: 6,
                    child: _Badge(label: l10n.premium, premium: true),
                  ),
                if (book.hasAudiobook)
                  const Positioned(
                    top: 6,
                    right: 6,
                    child: _IconBadge(icon: Icons.headphones_rounded),
                  ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              book.displayTitle(settings.locale),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: theme.textTheme.titleMedium?.copyWith(
                fontFamily: AppTheme.readingFont,
                fontFamilyFallback: const [AppTheme.bengaliFont],
                fontSize: 15,
                height: 1.35,
              ),
            ),
            const SizedBox(height: 3),
            Text(
              book.author?.displayName(settings.locale) ?? '',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: theme.textTheme.bodySmall,
            ),
            const SizedBox(height: 4),
            Row(
              children: [
                Expanded(
                  child: Text(
                    price,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: theme.textTheme.labelLarge?.copyWith(
                      color: theme.colorScheme.primary,
                      fontFamily: AppTheme.uiFont,
                    ),
                  ),
                ),
                if (book.ratingAvg != null && book.ratingCount > 0)
                  Text(
                    '★ ${BnNumeral.convert(book.ratingAvg!.toStringAsFixed(1))}',
                    style: theme.textTheme.bodySmall?.copyWith(color: AppColors.warning),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _Badge extends StatelessWidget {
  const _Badge({required this.label, this.premium = false});

  final String label;
  final bool premium;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return DecoratedBox(
      decoration: BoxDecoration(
        color: premium ? scheme.secondaryContainer : scheme.primaryContainer,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
        child: Text(
          label,
          style: Theme.of(context).textTheme.labelMedium?.copyWith(
                fontSize: 11,
                color: premium ? scheme.onSecondaryContainer : scheme.onPrimaryContainer,
              ),
        ),
      ),
    );
  }
}

class _IconBadge extends StatelessWidget {
  const _IconBadge({required this.icon});

  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: BoxDecoration(
        color: Theme.of(context).colorScheme.surface.withValues(alpha: 0.92),
        shape: BoxShape.circle,
      ),
      child: Padding(
        padding: const EdgeInsets.all(5),
        child: Icon(icon, size: 15, color: Theme.of(context).colorScheme.onSurface),
      ),
    );
  }
}

/// Layout maths shared by the grid widgets, so a sliver and a plain grid agree.
SliverGridDelegate _bookGridDelegate(double width) {
  const spacing = 12.0;
  final columns = width >= 720 ? 4 : (width >= 520 ? 3 : 2);
  final cardWidth = (width - (columns - 1) * spacing) / columns;

  return SliverGridDelegateWithFixedCrossAxisCount(
    crossAxisCount: columns,
    crossAxisSpacing: spacing,
    mainAxisSpacing: 16,
    mainAxisExtent: cardWidth * 1.5 + 112,
  );
}

/// A virtualised grid of book cards, for a [CustomScrollView].
///
/// Prefer this to [BookGrid] on any screen that can grow: a grid nested in a ListView has to
/// set shrinkWrap, which makes it lay out and build every card at once to measure its own
/// height. On a paginated screen that compounds — after three taps of "load more" a shrink-
/// wrapped grid is holding sixty built cards and sixty decoded covers, which is exactly the
/// jank and memory pressure a cheap phone cannot absorb. As a sliver the grid shares the
/// parent's viewport and builds only the rows on screen, whatever the item count.
class BookGridSliver extends StatelessWidget {
  const BookGridSliver({super.key, required this.books, required this.onTap, this.padding});

  final List<BookSummary> books;
  final void Function(BookSummary book) onTap;
  final EdgeInsets? padding;

  @override
  Widget build(BuildContext context) {
    final resolved = padding ?? const EdgeInsets.symmetric(horizontal: 16, vertical: 8);

    return SliverPadding(
      padding: resolved,
      sliver: SliverLayoutBuilder(
        builder: (context, constraints) {
          return SliverGrid.builder(
            gridDelegate: _bookGridDelegate(constraints.crossAxisExtent),
            itemCount: books.length,
            itemBuilder: (context, index) => BookCard(
              book: books[index],
              onTap: () => onTap(books[index]),
            ),
          );
        },
      ),
    );
  }
}

/// A standalone scrolling grid of book cards, for a screen that is nothing but the grid.
///
/// This scrolls on its own, so do not nest it inside another scroll view: compose
/// [BookGridSliver] into that view's slivers instead.
class BookGrid extends StatelessWidget {
  const BookGrid({super.key, required this.books, required this.onTap, this.padding});

  final List<BookSummary> books;
  final void Function(BookSummary book) onTap;
  final EdgeInsets? padding;

  @override
  Widget build(BuildContext context) {
    return CustomScrollView(
      slivers: [
        BookGridSliver(books: books, onTap: onTap, padding: padding),
      ],
    );
  }
}

class BookRail extends StatelessWidget {
  const BookRail({super.key, required this.books, required this.onTap});

  final List<BookSummary> books;
  final void Function(BookSummary book) onTap;

  @override
  Widget build(BuildContext context) {
    const cardWidth = 136.0;
    return SizedBox(
      height: cardWidth * 1.5 + 112,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        padding: const EdgeInsets.symmetric(horizontal: 16),
        itemCount: books.length,
        separatorBuilder: (_, __) => const SizedBox(width: 12),
        itemBuilder: (context, index) => SizedBox(
          width: cardWidth,
          child: BookCard(book: books[index], onTap: () => onTap(books[index])),
        ),
      ),
    );
  }
}

class AdSlot extends StatelessWidget {
  const AdSlot({super.key});

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: scheme.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: scheme.outlineVariant),
      ),
      child: Row(
        children: [
          Icon(Icons.campaign_outlined, color: scheme.onSurface.withValues(alpha: 0.5)),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              context.isBengali ? 'বিজ্ঞাপন' : 'Advertisement',
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ),
        ],
      ),
    );
  }
}

class InfoCard extends StatelessWidget {
  const InfoCard({super.key, required this.child, this.padding, this.color});

  final Widget child;
  final EdgeInsets? padding;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Container(
      width: double.infinity,
      padding: padding ?? const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: color ?? scheme.surface,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: scheme.outlineVariant),
      ),
      child: child,
    );
  }
}

class ProgressLine extends StatelessWidget {
  const ProgressLine({super.key, required this.value});

  final double value;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(999),
      child: LinearProgressIndicator(
        value: value.clamp(0, 1),
        minHeight: 6,
        backgroundColor: Theme.of(context).colorScheme.surfaceContainerHighest,
      ),
    );
  }
}

class PrimaryActionBar extends StatelessWidget {
  const PrimaryActionBar({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Container(
        padding: const EdgeInsets.fromLTRB(16, 10, 16, 10),
        decoration: BoxDecoration(
          color: Theme.of(context).colorScheme.surface,
          border: Border(top: BorderSide(color: Theme.of(context).colorScheme.outlineVariant)),
        ),
        child: child,
      ),
    );
  }
}

class LoadingButton extends StatelessWidget {
  const LoadingButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.loading = false,
    this.icon,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool loading;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return FilledButton.icon(
      onPressed: loading ? null : onPressed,
      icon: loading
          ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
          : Icon(icon ?? Icons.arrow_forward_rounded),
      label: Text(label),
    );
  }
}
