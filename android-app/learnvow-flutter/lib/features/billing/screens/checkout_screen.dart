import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../auth/data/session_controller.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../catalog/models/catalog_models.dart';
import '../data/billing_repository.dart';
import '../models/billing_models.dart';
import '../widgets/manual_payment.dart';
import 'billing_common.dart';

class AmountRow extends StatelessWidget {
  const AmountRow({super.key, required this.label, required this.value, this.bold = false});

  final String label;
  final String value;
  final bool bold;

  @override
  Widget build(BuildContext context) {
    final style = bold ? Theme.of(context).textTheme.titleMedium : Theme.of(context).textTheme.bodyMedium;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        children: [
          Expanded(child: Text(label, style: style)),
          Text(value, style: style),
        ],
      ),
    );
  }
}

class CheckoutScreen extends ConsumerStatefulWidget {
  const CheckoutScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<CheckoutScreen> createState() => _CheckoutScreenState();
}

class _CheckoutScreenState extends ConsumerState<CheckoutScreen> {
  late Future<BookDetail> _future;
  final _coupon = TextEditingController();
  CouponPreview? _preview;
  OrderCreationResult? _result;
  bool _busy = false;
  String? _couponError;

  @override
  void initState() {
    super.initState();
    _future = ref.read(catalogRepositoryProvider).book(widget.slug);
  }

  @override
  void dispose() {
    _coupon.dispose();
    super.dispose();
  }

  Future<void> _applyCoupon() async {
    if (_coupon.text.trim().isEmpty) return;
    setState(() {
      _busy = true;
      _couponError = null;
    });
    try {
      final preview = await ref.read(billingRepositoryProvider).validateCoupon(bookSlug: widget.slug, code: _coupon.text.trim());
      if (mounted) {
        setState(() {
          _preview = preview;
          _couponError = preview.valid ? null : (preview.message ?? context.l10n.enterValidValue);
        });
      }
    } catch (error) {
      if (mounted) setState(() => _couponError = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _createOrder() async {
    setState(() => _busy = true);
    try {
      final result = await ref.read(billingRepositoryProvider).createOrder(
            type: 'book',
            bookSlug: widget.slug,
            couponCode: _coupon.text.trim().isEmpty ? null : _coupon.text.trim(),
          );
      if (mounted) setState(() => _result = result);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _payWithBalance() async {
    final result = _result;
    if (result == null) return;
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.payWithBalance),
        content: Text('${context.l10n.total}: ${moneyText(context, result.order.totalPoisha)}'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.confirm)),
        ],
      ),
    );
    if (confirmed != true) return;
    setState(() => _busy = true);
    try {
      await ref.read(billingRepositoryProvider).payWithWallet(result.order.id);
      try {
        await ref.read(sessionProvider.notifier).refresh();
      } catch (_) {}
      if (!mounted) return;
      showAppSnack(context, context.l10n.addedToLibrary);
      context.go('/library');
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final config = ref.watch(appConfigProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.checkout)),
      body: FutureBuilder<BookDetail>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(
              message: friendlyError(context, snapshot.error!),
              onRetry: () => setState(() => _future = ref.read(catalogRepositoryProvider).book(widget.slug)),
            );
          }
          if (!config.isDirect) {
            return const Padding(
              padding: EdgeInsets.all(16),
              child: Align(alignment: Alignment.topCenter, child: PlayNoticeCard()),
            );
          }
          final book = snapshot.data!;
          final result = _result;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                child: Row(
                  children: [
                    SizedBox(width: 64, child: BookCover(url: book.summary.covers.best, radius: 8)),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(book.summary.title, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
                          const SizedBox(height: 4),
                          Text(
                            book.summary.isDrmFree ? l10n.free : moneyText(context, book.summary.pricePoisha),
                            style: Theme.of(context).textTheme.titleLarge?.copyWith(color: Theme.of(context).colorScheme.primary),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              if (result == null) ...[
                TextField(
                  controller: _coupon,
                  textCapitalization: TextCapitalization.characters,
                  decoration: InputDecoration(
                    labelText: l10n.couponCode,
                    suffixIcon: TextButton(onPressed: _busy ? null : _applyCoupon, child: Text(l10n.applyCoupon)),
                  ),
                ),
                if (_couponError != null)
                  Padding(padding: const EdgeInsets.only(top: 6), child: Text(_couponError!, style: const TextStyle(color: AppColors.error))),
                if (_preview != null && _preview!.valid && _preview!.message != null)
                  Padding(padding: const EdgeInsets.only(top: 6), child: Text(_preview!.message!, style: const TextStyle(color: AppColors.success))),
                const SizedBox(height: 16),
                LoadingButton(label: l10n.placeOrder, loading: _busy, onPressed: _createOrder, icon: Icons.lock_outline_rounded),
              ] else ...[
                InfoCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.orderSummary, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 8),
                      AmountRow(label: l10n.subtotal, value: moneyText(context, result.order.subtotalPoisha)),
                      if (result.order.discountPoisha > 0)
                        AmountRow(label: l10n.discount, value: '- ${moneyText(context, result.order.discountPoisha)}'),
                      const Divider(height: 20),
                      AmountRow(label: l10n.total, value: moneyText(context, result.order.totalPoisha), bold: true),
                      const SizedBox(height: 4),
                      Text('${l10n.orderDetails}: ${result.order.orderNumber}', style: Theme.of(context).textTheme.bodySmall),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  onPressed: _busy ? null : _payWithBalance,
                  icon: const Icon(Icons.account_balance_wallet_outlined),
                  label: Text(l10n.payWithBalance),
                ),
                const SizedBox(height: 18),
                ManualPaymentForm(
                  order: result.order,
                  accounts: result.accounts,
                  onCompleted: (_) {
                    if (mounted) context.go('/orders/${result.order.id}');
                  },
                ),
              ],
            ],
          );
        },
      ),
    );
  }
}
