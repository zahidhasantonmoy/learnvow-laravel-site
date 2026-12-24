import 'dart:ui';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../features/account/screens/account_screen.dart';
import '../../features/account/screens/account_support_screens.dart';
import '../../features/audiobook/screens/audiobook_screen.dart';
import '../../features/audiobook/widgets/mini_player.dart';
import '../../features/auth/data/session_controller.dart';
import '../../features/auth/screens/auth_screens.dart';
import '../../features/author_lite/screens/author_screens.dart';
import '../../features/billing/screens/billing_common.dart';
import '../../features/billing/screens/checkout_screen.dart';
import '../../features/billing/screens/gift_screens.dart';
import '../../features/billing/screens/orders_screens.dart';
import '../../features/billing/screens/print_orders_screen.dart';
import '../../features/billing/screens/wallet_screen.dart';
import '../../features/catalog/screens/author_series_screens.dart';
import '../../features/catalog/screens/book_detail_screen.dart';
import '../../features/catalog/screens/home_screen.dart';
import '../../features/catalog/screens/search_screen.dart';
import '../../features/engagement/screens/engagement_screens.dart';
import '../../features/engagement/screens/social_screens.dart';
import '../../features/library/screens/library_screen.dart';
import '../../features/onboarding/screens/onboarding_screen.dart';
import '../../features/reader/screens/reader_screen.dart';
import '../l10n/l10n.dart';
import '../storage/app_settings.dart';
import '../widgets/common.dart';

final routerProvider = Provider<GoRouter>((ref) {
  final refresh = ValueNotifier<int>(0);
  ref.listen(sessionProvider, (_, __) => refresh.value++);
  ref.listen(settingsProvider, (_, __) => refresh.value++);
  ref.onDispose(refresh.dispose);

  final initial = PlatformDispatcher.instance.defaultRouteName;
  final initialLocation = (initial.isEmpty || initial == '/') ? '/splash' : initial;

  final router = GoRouter(
    initialLocation: initialLocation,
    refreshListenable: refresh,
    redirect: (context, state) {
      final location = state.uri.toString();
      final path = state.uri.path;
      final settings = ref.read(settingsProvider);
      final session = ref.read(sessionProvider);
      final loggedIn = session.value != null;
      final isSplash = path == '/splash';
      final isOnboarding = path == '/onboarding';

      if (!settings.onboarded && !isSplash && !isOnboarding) {
        return '/onboarding?from=${Uri.encodeQueryComponent(location)}';
      }
      if (settings.onboarded && isOnboarding) {
        final from = state.uri.queryParameters['from'];
        if (from != null && from.startsWith('/') && !from.startsWith('//')) return from;
        return '/home';
      }
      if (loggedIn && (path == '/login' || path == '/register' || path == '/forgot-password')) {
        final redirectTo = state.uri.queryParameters['redirect'];
        if (redirectTo != null && redirectTo.startsWith('/') && !redirectTo.startsWith('//')) return redirectTo;
        return '/home';
      }

      final protected = _isProtected(path);
      if (protected && !loggedIn) {
        if (session.isLoading) {
          return '/splash?from=${Uri.encodeQueryComponent(location)}';
        }
        return '/login?redirect=${Uri.encodeQueryComponent(location)}';
      }

      if (path.startsWith('/author') && path != '/author/application' && loggedIn) {
        final user = session.value;
        if (user != null && !user.isAuthor) return '/author/application';
      }
      return null;
    },
    errorBuilder: (context, state) => Scaffold(
      appBar: AppBar(title: Text(context.l10n.appName)),
      body: AppErrorView(
        message: context.l10n.bookNotFound,
        onRetry: () => context.go('/home'),
      ),
    ),
    routes: [
      GoRoute(
        path: '/splash',
        builder: (context, state) => SplashScreen(from: state.uri.queryParameters['from']),
      ),
      GoRoute(
        path: '/onboarding',
        builder: (context, state) => OnboardingScreen(from: state.uri.queryParameters['from']),
      ),
      GoRoute(
        path: '/login',
        builder: (context, state) => LoginScreen(redirect: state.uri.queryParameters['redirect']),
      ),
      GoRoute(path: '/register', builder: (context, state) => const RegisterScreen()),
      GoRoute(path: '/forgot-password', builder: (context, state) => const ForgotPasswordScreen()),
      GoRoute(
        path: '/reset-password/:token',
        builder: (context, state) => ResetPasswordScreen(
          token: state.pathParameters['token'] ?? 'manual',
          email: state.uri.queryParameters['email'],
        ),
      ),
      GoRoute(path: '/verify/email', builder: (context, state) => const VerifyEmailScreen()),
      GoRoute(path: '/verify/phone', builder: (context, state) => const VerifyPhoneScreen()),
      StatefulShellRoute.indexedStack(
        builder: (context, state, navigationShell) => _ShellScaffold(navigationShell: navigationShell),
        branches: [
          StatefulShellBranch(routes: [GoRoute(path: '/home', builder: (context, state) => const HomeScreen())]),
          StatefulShellBranch(
            routes: [
              GoRoute(
                path: '/search',
                builder: (context, state) => SearchScreen(
                  initialQuery: state.uri.queryParameters['q'],
                  initialCategory: state.uri.queryParameters['category'],
                ),
              ),
            ],
          ),
          StatefulShellBranch(routes: [GoRoute(path: '/library', builder: (context, state) => const LibraryScreen())]),
          StatefulShellBranch(routes: [GoRoute(path: '/account', builder: (context, state) => const AccountScreen())]),
        ],
      ),
      GoRoute(path: '/books/:slug', builder: (context, state) => BookDetailScreen(slug: state.pathParameters['slug']!)),
      GoRoute(path: '/bn/books/:slug', builder: (context, state) => BookDetailScreen(slug: state.pathParameters['slug']!)),
      GoRoute(path: '/authors/:slug', builder: (context, state) => AuthorScreen(slug: state.pathParameters['slug']!)),
      GoRoute(path: '/series/:slug', builder: (context, state) => SeriesScreen(slug: state.pathParameters['slug']!)),
      GoRoute(path: '/reader/:slug', builder: (context, state) => OnlineReaderScreen(slug: state.pathParameters['slug']!)),
      GoRoute(
        path: '/reader/:slug/notebook',
        builder: (context, state) => NotebookScreen(slug: state.pathParameters['slug']!),
      ),
      GoRoute(
        path: '/offline-reader/:slug',
        builder: (context, state) => OfflineReaderScreen(slug: state.pathParameters['slug']!),
      ),
      GoRoute(path: '/offline-library', builder: (context, state) => const OfflineLibraryScreen()),
      GoRoute(path: '/audiobook/:slug', builder: (context, state) => AudiobookScreen(slug: state.pathParameters['slug']!)),
      GoRoute(path: '/subscription', builder: (context, state) => const SubscriptionScreen()),
      GoRoute(
        path: '/checkout',
        builder: (context, state) {
          final slug = state.uri.queryParameters['slug'];
          if (slug == null || slug.isEmpty) return const _MissingParamScreen();
          return CheckoutScreen(slug: slug);
        },
      ),
      GoRoute(path: '/wallet', builder: (context, state) => const WalletScreen()),
      GoRoute(path: '/orders', builder: (context, state) => const OrdersScreen()),
      GoRoute(
        path: '/orders/:id',
        builder: (context, state) => OrderDetailScreen(orderId: int.tryParse(state.pathParameters['id'] ?? '') ?? 0),
      ),
      GoRoute(
        path: '/gifts',
        builder: (context, state) => GiftsScreen(slug: state.uri.queryParameters['slug']),
      ),
      GoRoute(
        path: '/gifts/redeem',
        builder: (context, state) => GiftRedeemScreen(code: state.uri.queryParameters['code']),
      ),
      GoRoute(
        path: '/print-orders',
        builder: (context, state) => PrintOrdersScreen(
          slug: state.uri.queryParameters['slug'],
          kind: state.uri.queryParameters['kind'],
        ),
      ),
      GoRoute(path: '/wishlist', builder: (context, state) => const WishlistScreen()),
      GoRoute(path: '/following', builder: (context, state) => const FollowingScreen()),
      GoRoute(path: '/collections', builder: (context, state) => const CollectionsScreen()),
      GoRoute(
        path: '/collections/:id',
        builder: (context, state) => CollectionDetailScreen(id: int.tryParse(state.pathParameters['id'] ?? '') ?? 0),
      ),
      GoRoute(path: '/stats', builder: (context, state) => const StatsScreen()),
      GoRoute(path: '/vocabulary', builder: (context, state) => const VocabularyScreen()),
      GoRoute(path: '/vocabulary/quiz', builder: (context, state) => const QuizScreen()),
      GoRoute(path: '/notifications', builder: (context, state) => const NotificationsScreen()),
      GoRoute(path: '/referrals', builder: (context, state) => const ReferralsScreen()),
      GoRoute(path: '/clubs', builder: (context, state) => const ClubsScreen()),
      GoRoute(path: '/clubs/:slug', builder: (context, state) => ClubDetailScreen(slug: state.pathParameters['slug']!)),
      GoRoute(path: '/profile', builder: (context, state) => const ProfileScreen()),
      GoRoute(path: '/devices', builder: (context, state) => const DevicesScreen()),
      GoRoute(path: '/support', builder: (context, state) => const SupportListScreen()),
      GoRoute(
        path: '/support/:id',
        builder: (context, state) => SupportThreadScreen(id: int.tryParse(state.pathParameters['id'] ?? '') ?? 0),
      ),
      GoRoute(
        path: '/report',
        builder: (context, state) => ReportScreen(slug: state.uri.queryParameters['slug'] ?? ''),
      ),
      GoRoute(path: '/delete-account', builder: (context, state) => const DeleteAccountScreen()),
      GoRoute(path: '/author', builder: (context, state) => const AuthorDashboardScreen()),
      GoRoute(path: '/author/books', builder: (context, state) => const AuthorBooksScreen()),
      GoRoute(path: '/author/earnings', builder: (context, state) => const AuthorEarningsScreen()),
      GoRoute(path: '/author/payouts', builder: (context, state) => const AuthorPayoutsScreen()),
      GoRoute(path: '/author/reading-shares', builder: (context, state) => const AuthorReadingSharesScreen()),
      GoRoute(path: '/author/application', builder: (context, state) => const AuthorApplicationScreen()),
    ],
  );
  return router;
});

bool _isProtected(String path) {
  const prefixes = [
    '/audiobook',
    '/checkout',
    '/wallet',
    '/orders',
    '/subscription',
    '/gifts',
    '/print-orders',
    '/wishlist',
    '/following',
    '/collections',
    '/stats',
    '/vocabulary',
    '/notifications',
    '/referrals',
    '/clubs',
    '/profile',
    '/devices',
    '/support',
    '/report',
    '/delete-account',
    '/verify',
    '/author',
    '/offline-library',
    '/offline-reader',
    '/reader/',
  ];
  if (path.startsWith('/reader/')) {
    return path.endsWith('/notebook');
  }
  return prefixes.any((prefix) => path == prefix || path.startsWith('$prefix/'));
}

class _ShellScaffold extends StatelessWidget {
  const _ShellScaffold({required this.navigationShell});

  final StatefulNavigationShell navigationShell;

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      body: Column(
        children: [
          Expanded(child: navigationShell),
          const MiniPlayer(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: navigationShell.currentIndex,
        onDestinationSelected: (index) => navigationShell.goBranch(index, initialLocation: index == navigationShell.currentIndex),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.home_outlined), selectedIcon: const Icon(Icons.home_rounded), label: l10n.home),
          NavigationDestination(icon: const Icon(Icons.search_rounded), selectedIcon: const Icon(Icons.search_rounded), label: l10n.search),
          NavigationDestination(icon: const Icon(Icons.local_library_outlined), selectedIcon: const Icon(Icons.local_library_rounded), label: l10n.library),
          NavigationDestination(icon: const Icon(Icons.person_outline_rounded), selectedIcon: const Icon(Icons.person_rounded), label: l10n.account),
        ],
      ),
    );
  }
}

class _MissingParamScreen extends StatelessWidget {
  const _MissingParamScreen();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.checkout)),
      body: AppErrorView(message: context.l10n.bookNotFound, onRetry: () => context.go('/home')),
    );
  }
}
