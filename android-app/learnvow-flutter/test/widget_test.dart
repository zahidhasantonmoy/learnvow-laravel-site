import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_riverpod/misc.dart' show Override;
import 'package:flutter_test/flutter_test.dart';
import 'package:learnvow_flutter/app.dart';
import 'package:learnvow_flutter/core/config/app_config.dart';
import 'package:learnvow_flutter/core/l10n/bn_numeral.dart';
import 'package:learnvow_flutter/core/l10n/l10n.dart';
import 'package:learnvow_flutter/core/l10n/money_formatter.dart';
import 'package:learnvow_flutter/core/services/health_service.dart';
import 'package:learnvow_flutter/core/storage/app_settings.dart';
import 'package:learnvow_flutter/core/storage/key_value_store.dart';
import 'package:learnvow_flutter/core/theme/app_theme.dart';
import 'package:learnvow_flutter/core/widgets/common.dart';
import 'package:learnvow_flutter/features/auth/models/user_profile.dart';
import 'package:learnvow_flutter/features/billing/screens/billing_common.dart';
import 'package:learnvow_flutter/features/catalog/models/catalog_models.dart';

Widget _localized({
  required Widget child,
  Locale locale = const Locale('en'),
  List<Override> overrides = const [],
}) {
  return ProviderScope(
    overrides: [
      keyValueStoreProvider.overrideWithValue(MemoryKeyValueStore()),
      initialSettingsProvider.overrideWithValue(AppSettings(locale: locale.languageCode)),
      ...overrides,
    ],
    child: MaterialApp(
      theme: AppTheme.light(),
      locale: locale,
      supportedLocales: const [Locale('en'), Locale('bn')],
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: Scaffold(body: child),
    ),
  );
}

void main() {
  test('formats integer poisha without floating point drift', () {
    expect(MoneyFormatter.formatPoisha(9900), '৳99');
    expect(MoneyFormatter.formatPoisha(9950), '৳99.50');
    expect(MoneyFormatter.formatPoisha(0), '৳0');
    expect(MoneyFormatter.formatPoisha(-1250), '-৳12.50');
    expect(MoneyFormatter.formatPoisha(9900, bengaliNumerals: true), '৳৯৯');
  });

  test('converts digits and ratios to Bengali numerals', () {
    expect(BnNumeral.convert('2026-12-21'), '২০২৬-১২-২১');
    expect(BnNumeral.ratio(4, 5), '৪/৫');
    expect(BnNumeral.formatPercent(42.4), '৪২');
  });

  test('config asserts direct flavor consistency', () {
    const direct = AppConfig(
      apiBaseUrl: 'https://vynixcore.top/api/v1',
      flavor: AppFlavor.direct,
      enableInAppPayment: true,
      updateUrl: 'https://example.com/update',
    );
    expect(direct.isDirect, isTrue);
    expect(direct.isPlay, isFalse);
    const play = AppConfig(
      apiBaseUrl: 'https://vynixcore.top/api/v1',
      flavor: AppFlavor.play,
      enableInAppPayment: false,
      updateUrl: 'https://example.com/update',
    );
    expect(play.isPlay, isTrue);
  });

  testWidgets('BookCard uses a 2:3 cover ratio and localized price', (tester) async {
    final book = BookSummary.fromJson({
      'id': 1,
      'title': 'শেখার অঙ্গীকার',
      'slug': 'shekhar-ongikar',
      'price_bdt': 25000,
      'is_free': false,
      'author': {'pen_name': 'লেখক', 'slug': 'lekhok'},
    });
    await tester.pumpWidget(
      _localized(
        child: SizedBox(
          width: 170,
          child: BookCard(book: book, onTap: () {}),
        ),
      ),
    );
    await tester.pump();
    expect(find.text('শেখার অঙ্গীকার'), findsOneWidget);
    expect(find.text('৳250'), findsOneWidget);
    final covers = tester.widgetList<AspectRatio>(find.byType(AspectRatio));
    expect(covers.any((widget) => (widget.aspectRatio - (2 / 3)).abs() < 0.001), isTrue);
  });

  testWidgets('StatusChips keeps role, plan and status as separate chips', (tester) async {
    const user = UserProfile(
      id: 1,
      name: 'পাঠক',
      plan: 'premium',
      status: 'active',
      roles: ['reader'],
      phoneVerified: true,
    );
    await tester.pumpWidget(_localized(child: const Center(child: StatusChips(user: user))));
    expect(find.textContaining('Role: Reader'), findsOneWidget);
    expect(find.textContaining('Plan: Premium'), findsOneWidget);
    expect(find.textContaining('Status: Active'), findsOneWidget);
  });

  testWidgets('AdSlot is localized in Bengali', (tester) async {
    await tester.pumpWidget(
      _localized(locale: const Locale('bn'), child: const AdSlot()),
    );
    expect(find.text('বিজ্ঞাপন'), findsOneWidget);
  });

  testWidgets('AppGate blocks the app during maintenance', (tester) async {
    await tester.pumpWidget(
      _localized(
        overrides: [
          healthProvider.overrideWith(
            (ref) async => const AppHealth(
              maintenanceMode: true,
              maintenanceMessageEn: 'Down for maintenance',
              maintenanceMessageBn: 'রক্ষণাবেক্ষণ চলছে',
            ),
          ),
        ],
        child: const AppGate(child: Text('APP_CONTENT')),
      ),
    );
    await tester.pump();
    expect(find.text('Down for maintenance'), findsOneWidget);
    expect(find.text('APP_CONTENT'), findsNothing);
  });

  testWidgets('PlayNoticeCard explains the Reader-App payment boundary', (tester) async {
    await tester.pumpWidget(_localized(child: const Padding(padding: EdgeInsets.all(16), child: PlayNoticeCard())));
    expect(find.textContaining('Buy books and Premium on the LearnVow website'), findsOneWidget);
  });
}
