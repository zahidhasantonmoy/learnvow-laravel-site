import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../data/billing_repository.dart';
import '../models/billing_models.dart';
import 'billing_common.dart';

class WalletScreen extends ConsumerStatefulWidget {
  const WalletScreen({super.key});

  @override
  ConsumerState<WalletScreen> createState() => _WalletScreenState();
}

class _WalletScreenState extends ConsumerState<WalletScreen> {
  late Future<WalletData> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(billingRepositoryProvider).wallet();
  }

  void _reload() {
    setState(() => _future = ref.read(billingRepositoryProvider).wallet());
  }

  Future<void> _openTopUp(WalletData wallet) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      builder: (sheetContext) => TopUpSheet(
        wallet: wallet,
        onDone: () {
          Navigator.pop(sheetContext);
          _reload();
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final direct = ref.watch(appConfigProvider).isDirect;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.accountBalance),
        actions: [
          IconButton(onPressed: _reload, tooltip: l10n.retry, icon: const Icon(Icons.refresh_rounded)),
        ],
      ),
      body: FutureBuilder<WalletData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final wallet = snapshot.data!;
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                InfoCard(
                  color: Theme.of(context).colorScheme.primaryContainer,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.accountBalance,
                        style: Theme.of(context).textTheme.titleMedium?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        moneyText(context, wallet.balancePoisha),
                        style: Theme.of(context).textTheme.headlineLarge?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer),
                      ),
                      const SizedBox(height: 12),
                      if (direct)
                        FilledButton.icon(
                          onPressed: () => _openTopUp(wallet),
                          icon: const Icon(Icons.add_card_rounded),
                          label: Text(l10n.topUp),
                        )
                      else
                        Text(
                          l10n.playFlavorBody,
                          style: Theme.of(context).textTheme.bodySmall?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer),
                        ),
                    ],
                  ),
                ),
                if (!direct) ...[const SizedBox(height: 12), const PlayNoticeCard()],
                if (wallet.pendingTopupOrders.isNotEmpty) ...[
                  const SizedBox(height: 18),
                  Text(l10n.pendingVerification, style: Theme.of(context).textTheme.titleLarge),
                  const SizedBox(height: 8),
                  ...wallet.pendingTopupOrders.map(
                    (order) => Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: InfoCard(
                        child: Row(
                          children: [
                            Expanded(child: Text(order.orderNumber)),
                            Text(moneyText(context, order.totalPoisha)),
                            const SizedBox(width: 8),
                            Text(orderStatusLabel(context, order.status), style: TextStyle(color: orderStatusColor(order.status), fontSize: 12)),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 18),
                Text(context.isBengali ? 'লেজার হিস্ট্রি' : 'Ledger history', style: Theme.of(context).textTheme.titleLarge),
                const SizedBox(height: 8),
                if (wallet.transactions.isEmpty)
                  AppEmptyView(title: context.isBengali ? 'কোনো লেনদেন নেই।' : 'No transactions yet.', icon: Icons.receipt_long_outlined)
                else
                  ...wallet.transactions.map(
                    (tx) => Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: InfoCard(
                        padding: const EdgeInsets.all(12),
                        child: Row(
                          children: [
                            Icon(
                              tx.amountPoisha >= 0 ? Icons.south_west_rounded : Icons.north_east_rounded,
                              color: tx.amountPoisha >= 0 ? AppColors.success : AppColors.error,
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(tx.description ?? tx.type, style: Theme.of(context).textTheme.bodyMedium),
                                  if (tx.createdAt != null)
                                    Text(tx.createdAt!.toLocal().toString().split('.').first, style: Theme.of(context).textTheme.bodySmall),
                                ],
                              ),
                            ),
                            Text(
                              '${tx.amountPoisha >= 0 ? '+' : ''}${moneyText(context, tx.amountPoisha)}',
                              style: Theme.of(context).textTheme.labelLarge,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class TopUpSheet extends ConsumerStatefulWidget {
  const TopUpSheet({super.key, required this.wallet, required this.onDone});

  final WalletData wallet;
  final VoidCallback onDone;

  @override
  ConsumerState<TopUpSheet> createState() => _TopUpSheetState();
}

class _TopUpSheetState extends ConsumerState<TopUpSheet> {
  late int _amountPoisha = widget.wallet.topupPresets.isNotEmpty ? widget.wallet.topupPresets.first : 5000;
  final _custom = TextEditingController();
  final _trx = TextEditingController();
  final _sender = TextEditingController();
  String _provider = 'bkash';
  bool _busy = false;

  @override
  void dispose() {
    _custom.dispose();
    _trx.dispose();
    _sender.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_trx.text.trim().isEmpty) {
      showAppSnack(context, context.l10n.enterTrx, error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      await ref.read(billingRepositoryProvider).walletTopup(
            amountPoisha: _amountPoisha,
            provider: _provider,
            trxId: _trx.text.trim(),
            senderNumber: _sender.text.trim().isEmpty ? null : _sender.text.trim(),
          );
      if (!mounted) return;
      showAppSnack(context, context.l10n.pendingVerification);
      widget.onDone();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _copy(String value) async {
    await Clipboard.setData(ClipboardData(text: value));
    if (mounted) showAppSnack(context, context.l10n.copied);
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final accounts = widget.wallet.manualAccounts;
    final account = accounts[_provider];
    return Padding(
      padding: EdgeInsets.fromLTRB(18, 6, 18, MediaQuery.of(context).viewInsets.bottom + 20),
      child: SingleChildScrollView(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(l10n.topUp, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 14),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                for (final preset in widget.wallet.topupPresets)
                  ChoiceChip(
                    label: Text(moneyText(context, preset)),
                    selected: _custom.text.isEmpty && _amountPoisha == preset,
                    onSelected: (_) => setState(() {
                      _custom.clear();
                      _amountPoisha = preset;
                    }),
                  ),
              ],
            ),
            const SizedBox(height: 10),
            TextField(
              controller: _custom,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(labelText: context.isBengali ? 'অন্য পরিমাণ (টাকা)' : 'Other amount (Taka)'),
              onChanged: (value) {
                final taka = int.tryParse(value.trim());
                if (taka != null && taka > 0) {
                  setState(() => _amountPoisha = taka * 100);
                }
              },
            ),
            const SizedBox(height: 12),
            if (accounts.isNotEmpty)
              Wrap(
                spacing: 8,
                children: [
                  for (final entry in accounts.entries)
                    ChoiceChip(
                      label: Text(entry.value.displayLabel(context.isBengali ? 'bn' : 'en')),
                      selected: _provider == entry.key,
                      onSelected: (_) => setState(() => _provider = entry.key),
                    ),
                ],
              ),
            if (account != null) ...[
              const SizedBox(height: 10),
              InfoCard(
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(l10n.sendMoneyTo, style: Theme.of(context).textTheme.bodySmall),
                          Text(account.number, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontFamily: 'JetBrainsMono')),
                        ],
                      ),
                    ),
                    IconButton(onPressed: () => _copy(account.number), icon: const Icon(Icons.copy_rounded)),
                  ],
                ),
              ),
            ] else
              Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Text(
                  context.isBengali ? 'পেমেন্ট নম্বর লোড করা যায়নি।' : 'Payment numbers could not be loaded.',
                  style: const TextStyle(color: AppColors.warning),
                ),
              ),
            const SizedBox(height: 10),
            TextField(controller: _trx, decoration: InputDecoration(labelText: l10n.trxId)),
            const SizedBox(height: 10),
            TextField(controller: _sender, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: l10n.senderNumber)),
            const SizedBox(height: 12),
            Text('${l10n.amount}: ${moneyText(context, _amountPoisha)}', style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 10),
            LoadingButton(label: l10n.submitPayment, loading: _busy, onPressed: _submit, icon: Icons.verified_outlined),
          ],
        ),
      ),
    );
  }
}
