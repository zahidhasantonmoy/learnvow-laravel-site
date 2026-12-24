import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../data/billing_repository.dart';
import '../models/billing_models.dart';

class ManualPaymentForm extends ConsumerStatefulWidget {
  const ManualPaymentForm({
    super.key,
    required this.order,
    required this.accounts,
    this.existingPayment,
    this.onCompleted,
  });

  final OrderModel order;
  final Map<String, ManualAccount> accounts;
  final PaymentModel? existingPayment;
  final ValueChanged<PaymentModel>? onCompleted;

  @override
  ConsumerState<ManualPaymentForm> createState() => _ManualPaymentFormState();
}

class _ManualPaymentFormState extends ConsumerState<ManualPaymentForm> {
  final _trx = TextEditingController();
  final _sender = TextEditingController();
  String _provider = 'bkash';
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    if (widget.accounts.containsKey('bkash')) {
      _provider = 'bkash';
    } else if (widget.accounts.isNotEmpty) {
      _provider = widget.accounts.keys.first;
    }
  }

  @override
  void dispose() {
    _trx.dispose();
    _sender.dispose();
    super.dispose();
  }

  Future<void> _copy(String value) async {
    await Clipboard.setData(ClipboardData(text: value));
    if (mounted) showAppSnack(context, context.l10n.copied);
  }

  Future<void> _submit() async {
    final trx = _trx.text.trim();
    if (trx.isEmpty) {
      showAppSnack(context, context.l10n.enterTrx, error: true);
      return;
    }
    setState(() => _submitting = true);
    try {
      final repository = ref.read(billingRepositoryProvider);
      final PaymentModel payment;
      if (widget.existingPayment != null) {
        payment = await repository.fixTrx(
          orderId: widget.order.id,
          provider: _provider,
          trxId: trx,
          amountPoisha: widget.order.totalPoisha,
          senderNumber: _sender.text.trim().isEmpty ? null : _sender.text.trim(),
        );
      } else {
        payment = await repository.submitManualPayment(
          orderId: widget.order.id,
          provider: _provider,
          trxId: trx,
          amountPoisha: widget.order.totalPoisha,
          senderNumber: _sender.text.trim().isEmpty ? null : _sender.text.trim(),
        );
      }
      if (!mounted) return;
      showAppSnack(context, context.l10n.pendingVerification);
      widget.onCompleted?.call(payment);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final account = widget.accounts[_provider];
    final selectedNumber = account?.number ?? '';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        InfoCard(
          color: Theme.of(context).colorScheme.surfaceContainerHighest,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(l10n.manualPayment, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: 6),
              Text(l10n.orderSummary, style: Theme.of(context).textTheme.bodySmall),
              Row(
                children: [
                  Expanded(child: Text(widget.order.orderNumber, style: Theme.of(context).textTheme.bodyMedium)),
                  Text(moneyText(context, widget.order.totalPoisha), style: Theme.of(context).textTheme.titleLarge?.copyWith(color: Theme.of(context).colorScheme.primary)),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        if (widget.accounts.isNotEmpty)
          Wrap(
            spacing: 8,
            children: [
              for (final entry in widget.accounts.entries)
                ChoiceChip(
                  label: Text(entry.value.displayLabel(context.isBengali ? 'bn' : 'en')),
                  selected: _provider == entry.key,
                  onSelected: (_) => setState(() => _provider = entry.key),
                ),
            ],
          ),
        if (selectedNumber.isNotEmpty) ...[
          const SizedBox(height: 10),
          InfoCard(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l10n.sendMoneyTo, style: Theme.of(context).textTheme.bodySmall),
                      const SizedBox(height: 2),
                      Text(
                        selectedNumber,
                        style: Theme.of(context).textTheme.titleLarge?.copyWith(fontFamily: 'JetBrainsMono'),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  tooltip: l10n.copy,
                  onPressed: selectedNumber.isEmpty ? null : () => _copy(selectedNumber),
                  icon: const Icon(Icons.copy_rounded),
                ),
              ],
            ),
          ),
        ] else
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Text(context.isBengali ? 'পেমেন্ট নম্বর লোড করা যায়নি।' : 'Payment numbers could not be loaded.', style: const TextStyle(color: AppColors.warning)),
          ),
        const SizedBox(height: 12),
        TextField(
          controller: _trx,
          textCapitalization: TextCapitalization.characters,
          decoration: InputDecoration(labelText: l10n.trxId),
        ),
        const SizedBox(height: 10),
        TextField(
          controller: _sender,
          keyboardType: TextInputType.phone,
          decoration: InputDecoration(labelText: l10n.senderNumber),
        ),
        const SizedBox(height: 14),
        LoadingButton(
          label: widget.existingPayment != null ? l10n.fixTrxId : l10n.submitPayment,
          loading: _submitting,
          onPressed: _submit,
          icon: Icons.verified_outlined,
        ),
        const SizedBox(height: 8),
        Text(
          context.isBengali
              ? 'পেমেন্ট পাঠানোর পর অ্যাডমিন যাচাই করলে বইটি বা ব্যালেন্স স্বয়ংক্রিয়ভাবে যুক্ত হবে।'
              : 'After an admin verifies your payment, the book or balance is added automatically.',
          style: Theme.of(context).textTheme.bodySmall,
        ),
      ],
    );
  }
}
