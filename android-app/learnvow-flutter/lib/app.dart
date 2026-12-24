import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:package_info_plus/package_info_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import 'core/config/app_config.dart';
import 'core/l10n/l10n.dart';
import 'core/router/app_router.dart';
import 'core/services/health_service.dart';
import 'core/services/push_service.dart';
import 'core/storage/app_settings.dart';
import 'core/theme/app_colors.dart';
import 'core/theme/app_theme.dart';
import 'core/widgets/common.dart';
import 'features/auth/data/session_controller.dart';
import 'features/reader/data/sync_service.dart';

class LearnVowApp extends ConsumerStatefulWidget {
  const LearnVowApp({super.key});

  @override
  ConsumerState<LearnVowApp> createState() => _LearnVowAppState();
}

class _LearnVowAppState extends ConsumerState<LearnVowApp> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _bootstrapAuxiliary());
  }

  Future<void> _bootstrapAuxiliary() async {
    try {
      final push = ref.read(pushServiceProvider);
      push.onNavigate = (route) {
        try {
          ref.read(routerProvider).go(route);
        } catch (_) {}
      };
      await push.initialize();
      final user = ref.read(currentUserProvider);
      if (user != null) {
        await push.startForUser(ref.read(authRepositoryProvider));
      }
      await ref.read(syncServiceProvider).start();
    } catch (_) {
      // Push and sync are non-blocking; the app remains fully usable.
    }
  }

  @override
  Widget build(BuildContext context) {
    final settings = ref.watch(settingsProvider);
    final router = ref.watch(routerProvider);
    ref.listen(currentUserProvider, (previous, next) {
      final push = ref.read(pushServiceProvider);
      if (next != null) {
        push.initialize().then((_) => push.startForUser(ref.read(authRepositoryProvider))).catchError((_) {});
      } else {
        push.stop().catchError((_) {});
      }
    });
    return MaterialApp.router(
      title: 'LearnVow',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      themeMode: settings.themeMode,
      locale: Locale(settings.locale),
      supportedLocales: const [Locale('en'), Locale('bn')],
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      routerConfig: router,
      builder: (context, child) => AppGate(child: child ?? const SizedBox.shrink()),
    );
  }
}

class AppGate extends ConsumerStatefulWidget {
  const AppGate({super.key, required this.child});

  final Widget child;

  @override
  ConsumerState<AppGate> createState() => _AppGateState();
}

class _AppGateState extends ConsumerState<AppGate> {
  bool _updateChecked = false;

  Future<void> _maybeOptionalUpdate(String current, AppHealth health, String locale) async {
    if (_updateChecked) return;
    _updateChecked = true;
    if (compareSemver(current, health.minAndroidVersion) < 0) return;
    if (compareSemver(current, health.latestAndroidVersion) >= 0) return;
    await Future<void>.delayed(const Duration(milliseconds: 400));
    if (!mounted) return;
    final l10n = context.l10n;
    final update = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.isBengali ? 'নতুন সংস্করণ উপলব্ধ' : 'Update available'),
        content: Text(
          context.isBengali
              ? 'LearnVow-এর একটি নতুন সংস্করণ পাওয়া গেছে। আরও ভালো অভিজ্ঞতার জন্য আপডেট করুন।'
              : 'A newer version of LearnVow is available. Update for the best experience.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(l10n.close)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.isBengali ? 'আপডেট করুন' : 'Update')),
        ],
      ),
    );
    if (update == true) {
      final uri = Uri.tryParse(health.updateUrl);
      if (uri != null) await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    final healthAsync = ref.watch(healthProvider);
    final health = healthAsync.value;
    final locale = ref.watch(settingsProvider).locale;
    final bool needsVersionGate = health != null && (health.maintenanceMode || health.minAndroidVersion.isNotEmpty);
    if (!needsVersionGate) return widget.child;

    return FutureBuilder<PackageInfo>(
      future: PackageInfo.fromPlatform(),
      builder: (context, snapshot) {
        final current = snapshot.data?.version ?? '1.0.0';
        if (health.maintenanceMode) {
          return _BlockingNotice(
            icon: Icons.construction_rounded,
            title: context.isBengali ? 'আমরা ফিরে আসছি' : 'We will be right back',
            message: health.maintenanceMessage(locale).isNotEmpty
                ? health.maintenanceMessage(locale)
                : (context.isBengali ? 'LearnVow এখন রক্ষণাবেক্ষণের কাজ চলছে। কিছুক্ষণ পরে আবার চেষ্টা করুন।' : 'LearnVow is under maintenance. Please try again shortly.'),
            actionLabel: context.l10n.retry,
            action: () => ref.invalidate(healthProvider),
          );
        }
        if (snapshot.hasData && compareSemver(current, health.minAndroidVersion) < 0) {
          return _BlockingNotice(
            icon: Icons.system_update_rounded,
            title: context.isBengali ? 'আপডেট প্রয়োজন' : 'Update required',
            message: context.isBengali
                ? 'চালিয়ে যেতে LearnVow-এর সর্বশেষ সংস্করণ ইনস্টল করুন।'
                : 'Please install the latest version of LearnVow to continue.',
            actionLabel: context.isBengali ? 'আপডেট করুন' : 'Update',
            action: () async {
              final uri = Uri.tryParse(health.updateUrl);
              if (uri != null) await launchUrl(uri, mode: LaunchMode.externalApplication);
            },
          );
        }
        if (snapshot.hasData) {
          WidgetsBinding.instance.addPostFrameCallback((_) => _maybeOptionalUpdate(current, health, locale));
        }
        return widget.child;
      },
    );
  }
}

class _BlockingNotice extends StatelessWidget {
  const _BlockingNotice({
    required this.icon,
    required this.title,
    required this.message,
    required this.actionLabel,
    required this.action,
  });

  final IconData icon;
  final String title;
  final String message;
  final String actionLabel;
  final VoidCallback action;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    return Scaffold(
      backgroundColor: theme.scaffoldBackgroundColor,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(28),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const AppLogo(),
                const SizedBox(height: 28),
                Icon(icon, size: 56, color: theme.colorScheme.primary),
                const SizedBox(height: 16),
                Text(title, textAlign: TextAlign.center, style: theme.textTheme.headlineMedium),
                const SizedBox(height: 10),
                Text(message, textAlign: TextAlign.center, style: theme.textTheme.bodyLarge?.copyWith(color: AppColors.inkMuted)),
                const SizedBox(height: 22),
                FilledButton(onPressed: action, child: Text(actionLabel)),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

extension ConfigX on AppConfig {
  bool get isPlayStore => isPlay;
}
