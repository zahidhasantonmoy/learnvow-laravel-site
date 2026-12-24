import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/services/health_service.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../auth/data/session_controller.dart';

class SplashScreen extends ConsumerStatefulWidget {
  const SplashScreen({super.key, this.from});

  final String? from;

  @override
  ConsumerState<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends ConsumerState<SplashScreen> {
  @override
  void initState() {
    super.initState();
    _boot();
  }

  Future<void> _boot() async {
    await Future<void>.delayed(const Duration(milliseconds: 350));
    try {
      await ref.read(healthProvider.future).timeout(const Duration(seconds: 6));
    } catch (_) {}
    try {
      await ref.read(sessionProvider.future).timeout(const Duration(seconds: 8));
    } catch (_) {}
    if (!mounted) return;
    final settings = ref.read(settingsProvider);
    if (!settings.onboarded) {
      final deep = _safeFrom;
      context.go(deep == null ? '/onboarding' : '/onboarding?from=${Uri.encodeQueryComponent(deep)}');
      return;
    }
    context.go(_safeFrom ?? '/home');
  }

  String? get _safeFrom {
    final from = widget.from;
    if (from == null || from.isEmpty) return null;
    if (!from.startsWith('/') || from.startsWith('//')) return null;
    if (from.startsWith('/splash') || from.startsWith('/onboarding')) return null;
    return from;
  }

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Scaffold(
      backgroundColor: scheme.primary,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            LogoMark(size: 84, color: scheme.onPrimary),
            const SizedBox(height: 18),
            Text(
              context.l10n.appName,
              style: Theme.of(context).textTheme.headlineLarge?.copyWith(
                    color: scheme.onPrimary,
                    fontSize: 32,
                  ),
            ),
            const SizedBox(height: 6),
            Text(
              context.l10n.tagline,
              style: Theme.of(context).textTheme.bodyLarge?.copyWith(color: scheme.onPrimary.withValues(alpha: 0.86)),
            ),
            const SizedBox(height: 28),
            SizedBox(
              width: 24,
              height: 24,
              child: CircularProgressIndicator(strokeWidth: 2.5, color: scheme.onPrimary),
            ),
          ],
        ),
      ),
    );
  }
}

class OnboardingScreen extends ConsumerStatefulWidget {
  const OnboardingScreen({super.key, this.from});

  final String? from;

  @override
  ConsumerState<OnboardingScreen> createState() => _OnboardingScreenState();
}

class _OnboardingScreenState extends ConsumerState<OnboardingScreen> {
  String _locale = 'en';

  @override
  void initState() {
    super.initState();
    _locale = ref.read(settingsProvider).locale;
  }

  Future<void> _continue() async {
    await ref.read(settingsProvider.notifier).completeOnboarding(_locale);
    if (!mounted) return;
    final target = widget.from;
    if (target != null && target.startsWith('/') && !target.startsWith('//') && target != '/onboarding') {
      context.go(target);
    } else {
      context.go('/home');
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const SizedBox(height: 20),
              const AppLogo(),
              const Spacer(),
              Text(l10n.onboardingTitle, style: Theme.of(context).textTheme.headlineLarge),
              const SizedBox(height: 10),
              Text(
                l10n.onboardingSubtitle,
                style: Theme.of(context).textTheme.bodyLarge?.copyWith(color: AppColors.inkMuted),
              ),
              const SizedBox(height: 26),
              _LanguageCard(
                title: 'English',
                subtitle: 'Read in English',
                selected: _locale == 'en',
                onTap: () => setState(() => _locale = 'en'),
              ),
              const SizedBox(height: 12),
              _LanguageCard(
                title: 'বাংলা',
                subtitle: 'বাংলায় পড়ুন',
                selected: _locale == 'bn',
                onTap: () => setState(() => _locale = 'bn'),
              ),
              const Spacer(),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _continue,
                  child: Text(_locale == 'bn' ? 'চালিয়ে যান' : 'Continue'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _LanguageCard extends StatelessWidget {
  const _LanguageCard({
    required this.title,
    required this.subtitle,
    required this.selected,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    return Semantics(
      selected: selected,
      button: true,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Container(
          width: double.infinity,
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            color: selected ? scheme.primaryContainer : scheme.surface,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(
              color: selected ? scheme.primary : scheme.outlineVariant,
              width: selected ? 2 : 1,
            ),
          ),
          child: Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title, style: Theme.of(context).textTheme.titleLarge),
                    const SizedBox(height: 4),
                    Text(subtitle, style: Theme.of(context).textTheme.bodySmall),
                  ],
                ),
              ),
              Icon(
                selected ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded,
                color: selected ? scheme.primary : scheme.outline,
              ),
            ],
          ),
        ),
      ),
    );
  }
}
