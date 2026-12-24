import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/services/health_service.dart';
import '../../../core/services/refresh_signals.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../audiobook/data/audio_handler.dart';
import '../../auth/data/session_controller.dart';

class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = context.l10n;
    final user = ref.watch(currentUserProvider);
    if (user == null) {
      return Scaffold(
        appBar: AppBar(title: Text(l10n.account)),
        body: AppEmptyView(
          title: l10n.loginRequired,
          icon: Icons.person_outline_rounded,
          action: FilledButton(
            onPressed: () => context.push('/login?redirect=%2Faccount'),
            child: Text(l10n.login),
          ),
        ),
      );
    }

    final settings = ref.watch(settingsProvider);
    final health = ref.watch(healthProvider).value;
    final features = health?.features ?? const <String, bool>{};
    bool feature(String key) => features[key] ?? true;
    final theme = Theme.of(context);

    Future<void> logout() async {
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text(l10n.logout),
          content: Text(context.isBengali ? 'আপনি কি লগআউট করতে চান?' : 'Do you want to log out?'),
          actions: [
            TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(l10n.cancel)),
            FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(l10n.logout)),
          ],
        ),
      );
      if (confirmed != true) return;
      try {
        await ref.read(audioHandlerProvider).stop();
      } catch (_) {}
      await ref.read(sessionProvider.notifier).logout();
      try {
        await WebViewCookieManager().clearCookies();
      } catch (_) {}
      ref.read(dataRefreshProvider.notifier).bump();
      if (context.mounted) context.go('/home');
    }

    final sections = <_AccountLink>[
      _AccountLink(Icons.person_outline_rounded, l10n.profile, '/profile'),
      _AccountLink(Icons.devices_outlined, l10n.devices, '/devices'),
      _AccountLink(Icons.workspace_premium_outlined, l10n.subscriptions, '/subscription'),
      _AccountLink(Icons.account_balance_wallet_outlined, l10n.accountBalance, '/wallet'),
      _AccountLink(Icons.receipt_long_outlined, l10n.orders, '/orders'),
      _AccountLink(Icons.card_giftcard_rounded, l10n.giftBook, '/gifts'),
      _AccountLink(Icons.local_shipping_outlined, l10n.printOrder, '/print-orders'),
      _AccountLink(Icons.favorite_border_rounded, l10n.wishlist, '/wishlist'),
      _AccountLink(Icons.collections_bookmark_outlined, l10n.collections, '/collections'),
      _AccountLink(Icons.person_search_outlined, context.isBengali ? 'ফলো করা লেখক' : 'Authors you follow', '/following'),
      _AccountLink(Icons.insights_outlined, l10n.readingStats, '/stats'),
      _AccountLink(Icons.translate_rounded, l10n.vocabulary, '/vocabulary'),
      _AccountLink(Icons.notifications_none_rounded, l10n.notifications, '/notifications'),
      if (feature('referrals')) _AccountLink(Icons.group_add_outlined, l10n.referEarn, '/referrals'),
      if (feature('reading_circles')) _AccountLink(Icons.groups_outlined, l10n.bookClubs, '/clubs'),
      if (user.isAuthor)
        _AccountLink(Icons.edit_document, l10n.authorStudio, '/author')
      else
        _AccountLink(Icons.edit_document, l10n.applyAuthor, '/author/application'),
      _AccountLink(Icons.support_agent_rounded, l10n.support, '/support'),
    ];

    return Scaffold(
      appBar: AppBar(title: Text(l10n.account)),
      body: ListView(
        padding: const EdgeInsets.only(bottom: 28),
        children: [
          Padding(
            padding: const EdgeInsets.all(16),
            child: InfoCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      CircleAvatar(
                        radius: 26,
                        backgroundColor: theme.colorScheme.primaryContainer,
                        child: Text(
                          user.name.isEmpty ? 'L' : user.name.characters.first,
                          style: theme.textTheme.titleLarge?.copyWith(color: theme.colorScheme.onPrimaryContainer),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(user.name, style: theme.textTheme.titleLarge),
                            if (user.email != null) Text(user.email!, style: theme.textTheme.bodySmall),
                            if (user.phone != null) Text(user.phone!, style: theme.textTheme.bodySmall),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  StatusChips(user: user),
                  if (!user.canPurchase) ...[
                    const SizedBox(height: 12),
                    if (user.email != null && !user.emailVerified)
                      _VerifyPrompt(text: l10n.verifyEmailPrompt, action: l10n.verifyEmail, onTap: () => context.push('/verify/email')),
                    if (!user.phoneVerified)
                      _VerifyPrompt(text: l10n.verifyPhonePrompt, action: l10n.verifyPhone, onTap: () => context.push('/verify/phone')),
                  ],
                ],
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
            child: InfoCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(l10n.settings, style: theme.textTheme.titleMedium),
                  const SizedBox(height: 10),
                  Text(l10n.language, style: theme.textTheme.bodySmall),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    children: [
                      ChoiceChip(
                        label: Text(l10n.english),
                        selected: settings.locale == 'en',
                        onSelected: (_) => ref.read(settingsProvider.notifier).setLocale('en'),
                      ),
                      ChoiceChip(
                        label: Text(l10n.bangla),
                        selected: settings.locale == 'bn',
                        onSelected: (_) => ref.read(settingsProvider.notifier).setLocale('bn'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(l10n.theme, style: theme.textTheme.bodySmall),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    children: [
                      ChoiceChip(
                        label: Text(l10n.system),
                        selected: settings.theme == AppThemePref.system,
                        onSelected: (_) => ref.read(settingsProvider.notifier).setTheme(AppThemePref.system),
                      ),
                      ChoiceChip(
                        label: Text(l10n.light),
                        selected: settings.theme == AppThemePref.light,
                        onSelected: (_) => ref.read(settingsProvider.notifier).setTheme(AppThemePref.light),
                      ),
                      ChoiceChip(
                        label: Text(l10n.dark),
                        selected: settings.theme == AppThemePref.dark,
                        onSelected: (_) => ref.read(settingsProvider.notifier).setTheme(AppThemePref.dark),
                      ),
                    ],
                  ),
                  SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(l10n.bengaliNumerals, style: theme.textTheme.bodyMedium),
                    value: settings.bengaliNumerals,
                    onChanged: (value) => ref.read(settingsProvider.notifier).setBengaliNumerals(value),
                  ),
                ],
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: InfoCard(
              padding: EdgeInsets.zero,
              child: Column(
                children: [
                  for (var i = 0; i < sections.length; i++) ...[
                    ListTile(
                      leading: Icon(sections[i].icon),
                      title: Text(sections[i].label),
                      trailing: const Icon(Icons.chevron_right_rounded),
                      onTap: () => context.push(sections[i].route),
                    ),
                    if (i != sections.length - 1) const Divider(height: 1),
                  ],
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: OutlinedButton.icon(
              onPressed: logout,
              icon: const Icon(Icons.logout_rounded),
              label: Text(l10n.logout),
            ),
          ),
          const SizedBox(height: 8),
          Center(
            child: TextButton(
              onPressed: () => context.push('/delete-account'),
              child: Text(l10n.deleteAccount, style: const TextStyle(color: AppColors.error)),
            ),
          ),
        ],
      ),
    );
  }
}

class _AccountLink {
  const _AccountLink(this.icon, this.label, this.route);

  final IconData icon;
  final String label;
  final String route;
}

class _VerifyPrompt extends StatelessWidget {
  const _VerifyPrompt({required this.text, required this.action, required this.onTap});

  final String text;
  final String action;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        children: [
          const Icon(Icons.warning_amber_rounded, size: 18, color: AppColors.warning),
          const SizedBox(width: 8),
          Expanded(child: Text(text, style: Theme.of(context).textTheme.bodySmall)),
          TextButton(onPressed: onTap, child: Text(action)),
        ],
      ),
    );
  }
}
