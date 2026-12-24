import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/widgets/common.dart';
import '../../account/data/account_repository.dart';
import '../../auth/data/session_controller.dart';
import '../data/billing_repository.dart';
import '../models/billing_models.dart';
import '../widgets/manual_payment.dart';
import 'billing_common.dart';
import 'checkout_screen.dart';

class OrdersScreen extends ConsumerStatefulWidget {
  const OrdersScreen({super.key});

  @override
  ConsumerState<OrdersScreen> createState() => _OrdersScreenState();
}

class _OrdersScreenState extends ConsumerState<OrdersScreen> {
  late Future<List<OrderModel>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(billingRepositoryProvider).orders();
  }

  void _reload() {
    setState(() => _future = ref.read(billingRepositoryProvider).orders());
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.orders)),
      body: FutureBuilder<List<OrderModel>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final orders = snapshot.data ?? const [];
          if (orders.isEmpty) {
            return AppEmptyView(
              title: context.isBengali ? 'কোনো অর্ডার নেই।' : 'No orders yet.',
              icon: Icons.receipt_long_outlined,
            );
          }
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: orders.length,
              separatorBuilder: (_, __) => const SizedBox(height: 10),
              itemBuilder: (context, index) {
                final order = orders[index];
                return InkWell(
                  borderRadius: BorderRadius.circular(14),
                  onTap: () => context.push('/orders/${order.id}').then((_) => _reload()),
                  child: InfoCard(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                order.orderNumber,
                                style: Theme.of(context).textTheme.titleMedium?.copyWith(fontFamily: 'JetBrainsMono', fontSize: 14),
                              ),
                            ),
                            Text(
                              orderStatusLabel(context, order.status),
                              style: TextStyle(color: orderStatusColor(order.status), fontWeight: FontWeight.w600, fontSize: 12),
                            ),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                '${order.type.toUpperCase()} · ${order.items.isEmpty ? '' : order.items.first.title}',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: Theme.of(context).textTheme.bodySmall,
                              ),
                            ),
                            Text(moneyText(context, order.totalPoisha), style: Theme.of(context).textTheme.titleMedium),
                          ],
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}

class _OrderBundle {
  const _OrderBundle({required this.order, required this.accounts});

  final OrderModel order;
  final Map<String, ManualAccount> accounts;
}

class OrderDetailScreen extends ConsumerStatefulWidget {
  const OrderDetailScreen({super.key, required this.orderId});

  final int orderId;

  @override
  ConsumerState<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends ConsumerState<OrderDetailScreen> {
  late Future<_OrderBundle> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<_OrderBundle> _load() async {
    final billing = ref.read(billingRepositoryProvider);
    final order = await billing.order(widget.orderId);
    Map<String, ManualAccount> accounts = const {};
    try {
      accounts = (await billing.wallet()).manualAccounts;
    } catch (_) {}
    return _OrderBundle(order: order, accounts: accounts);
  }

  void _reload() {
    setState(() => _future = _load());
  }

  Future<void> _shareInvoice() async {
    try {
      await ref.read(accountRepositoryProvider).shareInvoice(widget.orderId);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.orderDetails),
        actions: [
          IconButton(tooltip: l10n.invoice, onPressed: _shareInvoice, icon: const Icon(Icons.picture_as_pdf_outlined)),
        ],
      ),
      body: FutureBuilder<_OrderBundle>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          }
          final bundle = snapshot.data!;
          final order = bundle.order;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            order.orderNumber,
                            style: Theme.of(context).textTheme.titleMedium?.copyWith(fontFamily: 'JetBrainsMono'),
                          ),
                        ),
                        Text(orderStatusLabel(context, order.status), style: TextStyle(color: orderStatusColor(order.status), fontWeight: FontWeight.w600)),
                      ],
                    ),
                    const Divider(height: 22),
                    AmountRow(label: l10n.subtotal, value: moneyText(context, order.subtotalPoisha)),
                    if (order.discountPoisha > 0) AmountRow(label: l10n.discount, value: '- ${moneyText(context, order.discountPoisha)}'),
                    AmountRow(label: l10n.total, value: moneyText(context, order.totalPoisha), bold: true),
                  ],
                ),
              ),
              if (order.items.isNotEmpty) ...[
                const SizedBox(height: 14),
                InfoCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.orderSummary, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 6),
                      ...order.items.map(
                        (item) => Padding(
                          padding: const EdgeInsets.symmetric(vertical: 4),
                          child: Row(
                            children: [
                              Expanded(child: Text('${item.title} × ${item.quantity}', style: Theme.of(context).textTheme.bodyMedium)),
                              Text(moneyText(context, item.grossPoisha), style: Theme.of(context).textTheme.bodyMedium),
                            ],
                          ),
                        ),
                      ),
                      if (order.giftCode != null) ...[
                        const SizedBox(height: 8),
                        Text('${l10n.redeemGift}: ${order.giftCode}', style: Theme.of(context).textTheme.labelLarge),
                      ],
                    ],
                  ),
                ),
              ],
              if (order.payments.isNotEmpty) ...[
                const SizedBox(height: 14),
                InfoCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.paymentMethod, style: Theme.of(context).textTheme.titleMedium),
                      const SizedBox(height: 6),
                      ...order.payments.map(
                        (payment) => Padding(
                          padding: const EdgeInsets.only(bottom: 6),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      '${(payment.provider ?? payment.method ?? '').toUpperCase()} · ${payment.trxId ?? ''}',
                                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(fontFamily: 'JetBrainsMono', fontSize: 13),
                                    ),
                                    Text(orderStatusLabel(context, payment.status), style: Theme.of(context).textTheme.bodySmall),
                                    if (payment.rejectionReason != null && payment.rejectionReason!.isNotEmpty)
                                      Text(payment.rejectionReason!, style: const TextStyle(color: errorColor, fontSize: 12)),
                                  ],
                                ),
                              ),
                              Text(moneyText(context, payment.amountPoisha), style: Theme.of(context).textTheme.bodyMedium),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              if (order.isPending && order.type != 'wallet_topup') ...[
                const SizedBox(height: 18),
                ManualPaymentForm(
                  order: order,
                  accounts: bundle.accounts,
                  existingPayment: order.latestPayment,
                  onCompleted: (_) => _reload(),
                ),
              ],
              if (order.type == 'wallet_topup' && order.isPending)
                Padding(
                  padding: const EdgeInsets.only(top: 14),
                  child: Text(l10n.pendingVerification, style: Theme.of(context).textTheme.bodyMedium),
                ),
              if (order.isPaid && ref.watch(isLoggedInProvider))
                Padding(
                  padding: const EdgeInsets.only(top: 14),
                  child: OutlinedButton.icon(
                    onPressed: () => context.push('/library'),
                    icon: const Icon(Icons.menu_book_rounded),
                    label: Text(l10n.myLibrary),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}

const Color errorColor = Color(0xFFDC2626);
