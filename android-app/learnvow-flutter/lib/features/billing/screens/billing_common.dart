import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/l10n/bn_numeral.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../auth/data/session_controller.dart';
import '../data/billing_repository.dart';
import '../models/billing_models.dart';
import '../widgets/manual_payment.dart';

String orderStatusLabel(BuildContext context, String status) {
  switch (status) {
    case 'paid':
      return context.isBengali ? 'পরিশোধিত' : 'Paid';
    case 'payment_submitted':
      return context.isBengali ? 'যাচাইয়ের অপেক্ষায়' : 'Pending verification';
    case 'cancelled':
      return context.isBengali ? 'বাতিল' : 'Cancelled';
    case 'refunded':
      return context.isBengali ? 'রিফান্ড' : 'Refunded';
    default:
      return context.isBengali ? 'অপেক্ষমাণ' : 'Pending';
  }
}

Color orderStatusColor(String status) {
  switch (status) {
    case 'paid':
      return AppColors.success;
    case 'cancelled':
    case 'refunded':
      return AppColors.error;
    default:
      return AppColors.warning;
  }
}

class PlayNoticeCard extends StatelessWidget {
  const PlayNoticeCard({super.key});

  @override
  Widget build(BuildContext context) {
    return InfoCard(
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
                Text(
                  context.l10n.playFlavorTitle,
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer),
                ),
                const SizedBox(height: 4),
                Text(
                  context.l10n.playFlavorBody,
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class SubscriptionScreen extends ConsumerStatefulWidget {
  const SubscriptionScreen({super.key});

  @override
  ConsumerState<SubscriptionScreen> createState() => _SubscriptionScreenState();
}

class _SubscriptionScreenState extends ConsumerState<SubscriptionScreen> {
  late Future<SubscriptionStatusData> _future;
  bool _busy = false;
  OrderCreationResult? _manualOrder;

  @override
  void initState() {
    super.initState();
    _future = ref.read(billingRepositoryProvider).subscriptionStatus();
  }

  void _reload() {
    setState(() {
      _manualOrder = null;
      _future = ref.read(billingRepositoryProvider).subscriptionStatus();
    });
  }

  Future<void> _run(Future<void> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
      try {
        await ref.read(sessionProvider.notifier).refresh();
      } catch (_) {}
      if (mounted) _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _startTrial() => _run(() async {
        await ref.read(billingRepositoryProvider).createSubscription(action: 'trial');
        if (mounted) showAppSnack(context, context.l10n.success);
      });

  Future<void> _renewWallet() => _run(() async {
        await ref.read(billingRepositoryProvider).createSubscription(action: 'renew', paymentMethod: 'wallet');
        if (mounted) showAppSnack(context, context.l10n.success);
      });

  Future<void> _renewManual() async {
    setState(() => _busy = true);
    try {
      final raw = await ref.read(billingRepositoryProvider).createSubscription(action: 'renew', paymentMethod: 'manual');
      if (!mounted) return;
      setState(() {
        _manualOrder = OrderCreationResult(
          order: OrderModel.fromJson(asMap(raw['order'])),
          accounts: ManualAccount.parseAccounts(raw['manual_accounts']),
          raw: raw,
        );
      });
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _cancel() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.cancelSubscription),
        content: Text(
          context.isBengali
              ? 'আপনি কি সাবস্ক্রিপশন বাতিল করতে চান? মেয়াদ শেষ পর্যন্ত প্রিমিয়াম সুবিধা থাকবে।'
              : 'Cancel your subscription? Premium access remains until the period ends.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.confirm)),
        ],
      ),
    );
    if (confirmed != true) return;
    await _run(() async {
      await ref.read(billingRepositoryProvider).cancelSubscription();
      if (mounted) showAppSnack(context, context.l10n.success);
    });
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final config = ref.watch(appConfigProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.subscriptions)),
      body: FutureBuilder<SubscriptionStatusData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final data = snapshot.data!;
          final subscription = data.subscription;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              if (!config.isDirect) ...[
                const PlayNoticeCard(),
                const SizedBox(height: 16),
              ],
              InfoCard(
                color: Theme.of(context).colorScheme.secondaryContainer,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Icon(Icons.workspace_premium_rounded, color: Theme.of(context).colorScheme.onSecondaryContainer),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            data.plan.name,
                            style: Theme.of(context).textTheme.titleLarge?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      '${moneyText(context, data.plan.pricePoisha)} / ${l10n.monthly}',
                      style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      context.isBengali
                          ? '${BnNumeral.convert(data.plan.trialDays)} দিনের ফ্রি ট্রায়াল · ${l10n.noAds}'
                          : '${data.plan.trialDays}-day free trial · ${l10n.noAds}',
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      l10n.premiumSubtitle,
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.onSecondaryContainer),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              InfoCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${l10n.planLabel}: ${data.userPlan == 'premium' ? l10n.premium : l10n.free}',
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    if (data.trialDaysRemaining != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 4),
                        child: Text(
                          context.isBengali
                              ? 'ট্রায়ালে ${BnNumeral.convert(data.trialDaysRemaining!)} দিন বাকি'
                              : '${data.trialDaysRemaining} trial days remaining',
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      ),
                    if (subscription != null) ...[
                      const SizedBox(height: 6),
                      Text(
                        '${l10n.statusLabel}: ${subscription.status}'
                        '${subscription.effectiveEnd == null ? '' : ' · ${_formatDate(subscription.effectiveEnd!)}'}',
                        style: Theme.of(context).textTheme.bodySmall,
                      ),
                      SwitchListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(l10n.autoRenew, style: Theme.of(context).textTheme.bodyMedium),
                        value: subscription.autoRenewFromWallet,
                        onChanged: _busy || !config.isDirect
                            ? null
                            : (value) => _run(() async {
                                  await ref.read(billingRepositoryProvider).toggleAutoRenew(value);
                                }),
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(height: 16),
              if (config.isDirect) ...[
                if (!data.hasUsedTrial) ...[
                  LoadingButton(
                    label: l10n.startFreeTrial,
                    loading: _busy,
                    onPressed: _startTrial,
                    icon: Icons.card_giftcard_rounded,
                  ),
                  const SizedBox(height: 10),
                ],
                LoadingButton(
                  label: '${l10n.renew} · ${l10n.manualPayment}',
                  loading: _busy,
                  onPressed: _renewManual,
                  icon: Icons.receipt_long_outlined,
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: _busy ? null : _renewWallet,
                  icon: const Icon(Icons.account_balance_wallet_outlined),
                  label: Text('${l10n.renew} · ${l10n.accountBalance}'),
                ),
                if (subscription != null && subscription.status != 'cancelled') ...[
                  const SizedBox(height: 8),
                  TextButton(
                    onPressed: _busy ? null : _cancel,
                    child: Text(l10n.cancelSubscription, style: const TextStyle(color: AppColors.error)),
                  ),
                ],
                if (_manualOrder != null) ...[
                  const SizedBox(height: 18),
                  ManualPaymentForm(
                    order: _manualOrder!.order,
                    accounts: _manualOrder!.accounts,
                    onCompleted: (_) {
                      if (mounted) _reload();
                    },
                  ),
                ],
              ],
            ],
          );
        },
      ),
    );
  }

  String _formatDate(DateTime date) =>
      '${date.day.toString().padLeft(2, '0')}/${date.month.toString().padLeft(2, '0')}/${date.year}';
}
