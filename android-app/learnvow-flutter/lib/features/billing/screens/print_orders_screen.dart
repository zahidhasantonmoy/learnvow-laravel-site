import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../data/billing_repository.dart';
import '../models/billing_models.dart';
import 'billing_common.dart';

class PrintOrdersScreen extends ConsumerStatefulWidget {
  const PrintOrdersScreen({super.key, this.slug, this.kind});

  final String? slug;
  final String? kind;

  @override
  ConsumerState<PrintOrdersScreen> createState() => _PrintOrdersScreenState();
}

class _PrintOrdersScreenState extends ConsumerState<PrintOrdersScreen> {
  late Future<List<PrintOrderModel>> _future;
  Map<String, ManualAccount> _accounts = const {};
  final _quantity = TextEditingController(text: '1');
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _address = TextEditingController();
  final _city = TextEditingController();
  final _trx = TextEditingController();
  final _sender = TextEditingController();
  String _podPayment = 'cod';
  String _pdfPayment = 'wallet';
  String _provider = 'bkash';
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(billingRepositoryProvider).printOrders();
    _loadAccounts();
  }

  @override
  void dispose() {
    _quantity.dispose();
    _name.dispose();
    _phone.dispose();
    _address.dispose();
    _city.dispose();
    _trx.dispose();
    _sender.dispose();
    super.dispose();
  }

  Future<void> _loadAccounts() async {
    try {
      final wallet = await ref.read(billingRepositoryProvider).wallet();
      if (mounted) setState(() => _accounts = wallet.manualAccounts);
    } catch (_) {}
  }

  void _reload() {
    setState(() => _future = ref.read(billingRepositoryProvider).printOrders());
  }

  Future<void> _createPod() async {
    final slug = widget.slug;
    if (slug == null) return;
    final qty = int.tryParse(_quantity.text.trim()) ?? 0;
    if (qty < 1 || _name.text.trim().isEmpty || _phone.text.trim().isEmpty || _address.text.trim().isEmpty || _city.text.trim().isEmpty) {
      showAppSnack(context, context.l10n.enterValidValue, error: true);
      return;
    }
    if (_podPayment == 'manual' && _trx.text.trim().isEmpty) {
      showAppSnack(context, context.l10n.enterTrx, error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      final result = await ref.read(billingRepositoryProvider).createPodOrder(
            slug: slug,
            quantity: qty,
            name: _name.text.trim(),
            phone: _phone.text.trim(),
            address: _address.text.trim(),
            city: _city.text.trim(),
            paymentMethod: _podPayment,
            provider: _podPayment == 'manual' ? _provider : null,
            trxId: _podPayment == 'manual' ? _trx.text.trim() : null,
            senderNumber: _sender.text.trim().isEmpty ? null : _sender.text.trim(),
          );
      if (!mounted) return;
      final breakdown = asMap(result['breakdown']);
      final total = (breakdown['total_poisha'] as num?)?.toInt();
      showAppSnack(context, total == null ? context.l10n.success : '${context.l10n.success} · ${moneyText(context, total)}');
      _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _createPdf() async {
    final slug = widget.slug;
    if (slug == null) return;
    if (_pdfPayment == 'manual' && _trx.text.trim().isEmpty) {
      showAppSnack(context, context.l10n.enterTrx, error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      await ref.read(billingRepositoryProvider).createPrintPdfOrder(
            slug: slug,
            paymentMethod: _pdfPayment,
            provider: _pdfPayment == 'manual' ? _provider : null,
            trxId: _pdfPayment == 'manual' ? _trx.text.trim() : null,
            senderNumber: _sender.text.trim().isEmpty ? null : _sender.text.trim(),
          );
      if (!mounted) return;
      showAppSnack(context, context.l10n.success);
      _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _downloadPdf(int pdfId) async {
    try {
      final bytes = await ref.read(billingRepositoryProvider).downloadPrintPdf(pdfId);
      if (!mounted) return;
      await SharePlus.instance.share(
        ShareParams(
          files: [XFile.fromData(Uint8List.fromList(bytes), mimeType: 'application/pdf', name: 'learnvow-print-$pdfId.pdf')],
          text: context.l10n.printPdf,
        ),
      );
    } on ApiException catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } catch (_) {
      if (mounted) showAppSnack(context, context.l10n.errorGeneric, error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final direct = ref.watch(appConfigProvider).isDirect;
    final showForm = direct && widget.slug != null && (widget.kind == 'pod' || widget.kind == 'pdf');
    final account = _accounts[_provider];
    return Scaffold(
      appBar: AppBar(title: Text(l10n.printOrder)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (!direct) const PlayNoticeCard(),
          if (showForm && widget.kind == 'pod') ...[
            Text(l10n.printOrder, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 10),
            TextField(controller: _quantity, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: l10n.quantity)),
            const SizedBox(height: 10),
            TextField(controller: _name, decoration: InputDecoration(labelText: l10n.shippingName)),
            const SizedBox(height: 10),
            TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: l10n.shippingPhone)),
            const SizedBox(height: 10),
            TextField(controller: _address, maxLines: 2, decoration: InputDecoration(labelText: l10n.shippingAddress)),
            const SizedBox(height: 10),
            TextField(controller: _city, decoration: InputDecoration(labelText: l10n.shippingCity)),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              children: [
                ChoiceChip(label: Text(l10n.cod), selected: _podPayment == 'cod', onSelected: (_) => setState(() => _podPayment = 'cod')),
                ChoiceChip(label: Text(l10n.manualPayment), selected: _podPayment == 'manual', onSelected: (_) => setState(() => _podPayment = 'manual')),
              ],
            ),
            if (_podPayment == 'manual') _manualFields(account),
            const SizedBox(height: 14),
            LoadingButton(label: l10n.placeOrder, loading: _busy, onPressed: _createPod, icon: Icons.local_shipping_outlined),
            const SizedBox(height: 22),
          ],
          if (showForm && widget.kind == 'pdf') ...[
            Text(l10n.printPdf, style: Theme.of(context).textTheme.titleLarge),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              children: [
                ChoiceChip(label: Text(l10n.accountBalance), selected: _pdfPayment == 'wallet', onSelected: (_) => setState(() => _pdfPayment = 'wallet')),
                ChoiceChip(label: Text(l10n.manualPayment), selected: _pdfPayment == 'manual', onSelected: (_) => setState(() => _pdfPayment = 'manual')),
              ],
            ),
            if (_pdfPayment == 'manual') _manualFields(account),
            const SizedBox(height: 14),
            LoadingButton(label: l10n.placeOrder, loading: _busy, onPressed: _createPdf, icon: Icons.picture_as_pdf_outlined),
            const SizedBox(height: 22),
          ],
          Row(
            children: [
              Expanded(child: Text(l10n.orders, style: Theme.of(context).textTheme.titleLarge)),
              IconButton(onPressed: _reload, icon: const Icon(Icons.refresh_rounded)),
            ],
          ),
          const SizedBox(height: 8),
          FutureBuilder<List<PrintOrderModel>>(
            future: _future,
            builder: (context, snapshot) {
              if (snapshot.connectionState == ConnectionState.waiting) {
                return const Padding(padding: EdgeInsets.all(18), child: Center(child: CircularProgressIndicator()));
              }
              if (snapshot.hasError) {
                return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload, compact: true);
              }
              final orders = snapshot.data ?? const [];
              if (orders.isEmpty) {
                return Text(context.isBengali ? 'কোনো প্রিন্ট অর্ডার নেই।' : 'No print orders yet.', style: Theme.of(context).textTheme.bodySmall);
              }
              return Column(
                children: orders.map((order) {
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: InfoCard(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(child: Text(order.bookTitle ?? '#${order.id}', style: Theme.of(context).textTheme.titleMedium)),
                              Text(order.status, style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w600, fontSize: 12)),
                            ],
                          ),
                          if (order.courier != null || order.trackingNumber != null)
                            Padding(
                              padding: const EdgeInsets.only(top: 4),
                              child: Text('${order.courier ?? ''} ${order.trackingNumber ?? ''}'.trim(), style: Theme.of(context).textTheme.bodySmall),
                            ),
                          if (order.trackingNotes != null && order.trackingNotes!.isNotEmpty)
                            Padding(
                              padding: const EdgeInsets.only(top: 4),
                              child: Text(order.trackingNotes!, style: Theme.of(context).textTheme.bodySmall),
                            ),
                          ...order.pdfDownloads.map(
                            (pdf) => Align(
                              alignment: Alignment.centerLeft,
                              child: TextButton.icon(
                                onPressed: () => _downloadPdf((pdf['id'] as num).toInt()),
                                icon: const Icon(Icons.download_rounded),
                                label: Text(l10n.printPdf),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                }).toList(),
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _manualFields(ManualAccount? account) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const SizedBox(height: 12),
        if (_accounts.isNotEmpty)
          Wrap(
            spacing: 8,
            children: [
              for (final entry in _accounts.entries)
                ChoiceChip(label: Text(entry.value.displayLabel(context.isBengali ? 'bn' : 'en')), selected: _provider == entry.key, onSelected: (_) => setState(() => _provider = entry.key)),
            ],
          ),
        if (account != null) ...[
          const SizedBox(height: 8),
          InfoCard(
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(context.l10n.sendMoneyTo, style: Theme.of(context).textTheme.bodySmall),
                      Text(account.number, style: Theme.of(context).textTheme.titleLarge?.copyWith(fontFamily: 'JetBrainsMono')),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 10),
        TextField(controller: _trx, decoration: InputDecoration(labelText: context.l10n.trxId)),
        const SizedBox(height: 10),
        TextField(controller: _sender, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: context.l10n.senderNumber)),
        const SizedBox(height: 10),
      ],
    );
  }
}
