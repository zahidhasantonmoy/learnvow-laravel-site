import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:learnvow_flutter/core/l10n/l10n.dart';
import 'package:learnvow_flutter/core/storage/app_settings.dart';
import 'package:learnvow_flutter/core/storage/key_value_store.dart';
import 'package:learnvow_flutter/core/theme/app_theme.dart';
import 'package:learnvow_flutter/core/widgets/common.dart';
import 'package:learnvow_flutter/features/catalog/models/catalog_models.dart';

/// Guards the two render costs that decide whether the app stays smooth on a cheap
/// phone. Both are invisible in a screenshot and neither is caught by `flutter analyze`,
/// so without these tests a refactor can silently reintroduce either one.
Widget _host({required Widget child, double width = 400, double pixelRatio = 2.0}) {
  return ProviderScope(
    overrides: [
      keyValueStoreProvider.overrideWithValue(MemoryKeyValueStore()),
      initialSettingsProvider.overrideWithValue(const AppSettings(locale: 'en')),
    ],
    child: MaterialApp(
      theme: AppTheme.light(),
      locale: const Locale('en'),
      supportedLocales: const [Locale('en'), Locale('bn')],
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
      ],
      home: Scaffold(
        body: MediaQuery(
          data: MediaQueryData(devicePixelRatio: pixelRatio),
          child: SizedBox(width: width, child: child),
        ),
      ),
    ),
  );
}

BookSummary _book(int id) => BookSummary.fromJson({
      'id': id,
      'title': 'বই $id',
      'slug': 'boi-$id',
      'price_bdt': 10000,
      'is_free': false,
      'author': {'pen_name': 'লেখক', 'slug': 'lekhok'},
      'covers': {
        'thumb': 'https://example.test/$id-thumb.webp',
        'card': 'https://example.test/$id-card.webp',
        'detail': 'https://example.test/$id-detail.webp',
      },
    });

void main() {
  group('BookCover decodes at the size it is painted', () {
    testWidgets('caps the decode to the painted width in physical pixels', (tester) async {
      await tester.pumpWidget(
        _host(
          width: 48,
          pixelRatio: 2.0,
          child: BookCover(covers: _book(1).covers),
        ),
      );
      await tester.pump();

      final image = tester.widget<CachedNetworkImage>(find.byType(CachedNetworkImage));

      // 48 logical px at 2x = 96 physical px, not the cover's full 360 or 720.
      expect(image.memCacheWidth, 96);
    });

    testWidgets('picks the smallest variant that still covers the painted width', (tester) async {
      // A 36 px list thumbnail at 2x needs 72 px: the thumb is plenty.
      await tester.pumpWidget(
        _host(width: 36, child: BookCover(covers: _book(2).covers)),
      );
      await tester.pump();
      expect(
        tester.widget<CachedNetworkImage>(find.byType(CachedNetworkImage)).imageUrl,
        'https://example.test/2-thumb.webp',
      );

      // A full-bleed detail hero needs every pixel the server published.
      await tester.pumpWidget(
        _host(width: 400, child: BookCover(covers: _book(3).covers)),
      );
      await tester.pump();
      expect(
        tester.widget<CachedNetworkImage>(find.byType(CachedNetworkImage)).imageUrl,
        'https://example.test/3-detail.webp',
      );
    });

    testWidgets('keeps a grid card on the card variant even on a 3x screen', (tester) async {
      // A two-column grid on a 375 px phone gives each card about 165 logical px, which is
      // 496 physical px at 3x. That is more than the 360 px card holds, but pulling the
      // 720 px detail for every tile would cost roughly a megabyte more per screen of
      // results on metered data to fix a stretch nobody can see.
      await tester.pumpWidget(
        _host(width: 165, pixelRatio: 3.0, child: BookCover(covers: _book(4).covers)),
      );
      await tester.pump();

      final image = tester.widget<CachedNetworkImage>(find.byType(CachedNetworkImage));
      expect(image.imageUrl, 'https://example.test/4-card.webp');
      expect(image.memCacheWidth, 495);
    });

    testWidgets('still honours a plain url when no cover set is given', (tester) async {
      await tester.pumpWidget(
        _host(width: 64, child: const BookCover(url: 'https://example.test/solo.webp')),
      );
      await tester.pump();

      final image = tester.widget<CachedNetworkImage>(find.byType(CachedNetworkImage));
      expect(image.imageUrl, 'https://example.test/solo.webp');
      expect(image.memCacheWidth, 128);
    });
  });

  group('book grids stay virtualised', () {
    testWidgets('BookGridSliver builds only the rows on screen', (tester) async {
      // Three pages of results, as a reader gets after tapping "load more" twice.
      final books = List.generate(60, _book);

      await tester.pumpWidget(
        _host(
          width: 400,
          child: CustomScrollView(
            slivers: [BookGridSliver(books: books, onTap: (_) {})],
          ),
        ),
      );
      await tester.pump();

      final built = tester.widgetList<BookCard>(find.byType(BookCard)).length;
      // Rows are ~403 px tall, so a 600 px viewport holds two: four cards, not sixty.
      // The bound is loose enough to survive a change in Flutter's cacheExtent and tight
      // enough to fail outright if the grid ever goes back to shrink-wrapping.
      expect(
        built,
        lessThan(12),
        reason: 'built $built of ${books.length} cards — the grid is not virtualising',
      );
      expect(built, greaterThan(0), reason: 'the visible rows must still render');
    });

    testWidgets('scrolling the sliver grid reveals later books', (tester) async {
      final books = List.generate(60, _book);

      await tester.pumpWidget(
        _host(
          width: 400,
          child: CustomScrollView(
            slivers: [BookGridSliver(books: books, onTap: (_) {})],
          ),
        ),
      );
      await tester.pump();
      expect(find.text('বই 59'), findsNothing);

      // The grid is ~12,500 px tall here, so scroll until the last card is actually built.
      await tester.scrollUntilVisible(find.text('বই 59'), 600, maxScrolls: 60);

      expect(find.text('বই 59'), findsOneWidget);
    });
  });
}
