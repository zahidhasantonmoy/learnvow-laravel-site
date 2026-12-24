import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../catalog/models/catalog_models.dart';
import '../data/billing_repository.dart';
import '../models/billing_models.dart';
import '../widgets/manual_payment.dart';
import 'billing_common.dart';

class GiftsScreen extends ConsumerStatefulWidget {
  const GiftsScreen({super.key, this.slug});

  final String? slug;

  @override
  ConsumerState<GiftsScreen> createState() => _GiftsScreenState();
}

class _GiftsScreenState extends ConsumerState<GiftsScreen> {
  final _recipient = TextEditingController();
  final _message = TextEditingController();
  late Future<GiftHistoryData> _history;
  List<BookSummary> _books = const [];
  String? _selectedSlug;
  String _method = 'manual';
  bool _busy = false;
  OrderCreationResult? _manualOrder;

  @override
  void initState() {
    super.initState();
    _selectedSlug = widget.slug;
    _history = ref.read(billingRepositoryProvider).giftHistory();
    if (_selectedSlug == null) _loadBooks();
  }

  @override
  void dispose() {
    _recipient.dispose();
    _message.dispose();
    super.dispose();
  }

  Future<void> _loadBooks() async {
    try {
      final result = await ref.read(catalogRepositoryProvider).browse(filter: 'paid', perPage: 48);
      if (mounted) {
        setState(() {
          _books = result.items;
          _selectedSlug ??= _books.isEmpty ? null : _books.first.slug;
        });
      }
    } catch (_) {}
  }

  void _reload() {
    setState(() => _history = ref.read(billingRepositoryProvider).giftHistory());
  }

  Future<void> _submit() async {
    final slug = _selectedSlug;
    if (slug == null || _recipient.text.trim().isEmpty) {
      showAppSnack(context, context.l10n.enterValidValue, error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      final result = await ref.read(billingRepositoryProvider).giftBook(
            slug: slug,
            recipientContact: _recipient.text.trim(),
            message: _message.text.trim(),
            paymentMethod: _method,
          );
      if (!mounted) return;
      if (_method == 'manual') {
        setState(() => _manualOrder = result);
      } else {
        showAppSnack(context, '${context.l10n.success}${result.order.giftCode == null ? '' : ' · ${result.order.giftCode}'}');
        _recipient.clear();
        _message.clear();
        _reload();
      }
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final direct = ref.watch(appConfigProvider).isDirect;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.giftBook),
        actions: [
          TextButton(onPressed: () => context.push('/gifts/redeem'), child: Text(l10n.redeemGift)),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (!direct) const PlayNoticeCard(),
          if (direct) ...[
            if (widget.slug == null && _books.isNotEmpty)
              DropdownButtonFormField<String>(
                value: _selectedSlug,
                isExpanded: true,
                decoration: InputDecoration(labelText: l10n.selectBook),
                items: _books
                    .map((book) => DropdownMenuItem(value: book.slug, child: Text(book.title, maxLines: 1, overflow: TextOverflow.ellipsis)))
                    .toList(),
                onChanged: (value) => setState(() => _selectedSlug = value),
              ),
            if (widget.slug == null && _books.isEmpty)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Text(context.isBengali ? 'বইয়ের পাতা থেকে উপহার পাঠান।' : 'Open a book page to send it as a gift.'),
              ),
            const SizedBox(height: 12),
            TextField(controller: _recipient, decoration: InputDecoration(labelText: context.isBengali ? 'প্রাপকের ইমেইল বা ফোন' : 'Recipient email or phone')),
            const SizedBox(height: 10),
            TextField(controller: _message, maxLines: 3, decoration: InputDecoration(labelText: l10n.message)),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              children: [
                ChoiceChip(label: Text(l10n.manualPayment), selected: _method == 'manual', onSelected: (_) => setState(() => _method = 'manual')),
                ChoiceChip(label: Text(l10n.accountBalance), selected: _method == 'wallet', onSelected: (_) => setState(() => _method = 'wallet')),
              ],
            ),
            const SizedBox(height: 12),
            LoadingButton(label: l10n.giftBook, loading: _busy, onPressed: _submit, icon: Icons.card_giftcard_rounded),
            if (_manualOrder != null) ...[
              const SizedBox(height: 18),
              ManualPaymentForm(
                order: _manualOrder!.order,
                accounts: _manualOrder!.accounts,
                onCompleted: (_) {
                  if (mounted) {
                    setState(() => _manualOrder = null);
                    _reload();
                  }
                },
              ),
            ],
          ],
          const SizedBox(height: 22),
          Text(l10n.orders, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 8),
          FutureBuilder<GiftHistoryData>(
            future: _history,
            builder: (context, snapshot) {
              if (snapshot.connectionState == ConnectionState.waiting) {
                return const Padding(padding: EdgeInsets.all(16), child: Center(child: CircularProgressIndicator()));
              }
              if (snapshot.hasError) {
                // A red line with no way out strands the reader on a flaky
                // connection: give them a retry instead of forcing a screen exit.
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(friendlyError(context, snapshot.error!), style: const TextStyle(color: AppColors.error)),
                    const SizedBox(height: 8),
                    OutlinedButton.icon(
                      onPressed: _reload,
                      icon: const Icon(Icons.refresh_rounded),
                      label: Text(context.l10n.retry),
                    ),
                  ],
                );
              }
              final data = snapshot.data!;
              if (data.sent.isEmpty && data.received.isEmpty) {
                return Text(context.isBengali ? 'এখনো কোনো উপহার নেই।' : 'No gifts yet.', style: Theme.of(context).textTheme.bodySmall);
              }
              return Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (data.sent.isNotEmpty) ...[
                    Text(context.isBengali ? 'পাঠানো উপহার' : 'Sent', style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 6),
                    ...data.sent.map((gift) => _GiftTile(gift: gift)),
                  ],
                  if (data.received.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    Text(context.isBengali ? 'প্রাপ্ত উপহার' : 'Received', style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 6),
                    ...data.received.map((gift) => _GiftTile(gift: gift)),
                  ],
                ],
              );
            },
          ),
        ],
      ),
    );
  }
}

class _GiftTile extends StatelessWidget {
  const _GiftTile({required this.gift});

  final Map<String, dynamic> gift;

  @override
  Widget build(BuildContext context) {
    final book = gift['book'];
    final title = gift['book_title']?.toString() ??
        (gift['order'] is Map && (gift['order'] as Map)['items'] is List && ((gift['order'] as Map)['items'] as List).isNotEmpty
            ? (((gift['order'] as Map)['items'] as List).first as Map)['title_snapshot']?.toString()
            : null) ??
        (book is Map ? book['title']?.toString() : null) ??
        context.l10n.giftBook;
    final status = gift['status']?.toString() ?? '';
    final code = gift['code']?.toString();
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: InfoCard(
        padding: const EdgeInsets.all(12),
        child: Row(
          children: [
            const Icon(Icons.card_giftcard_rounded),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.titleMedium),
                  if (code != null) Text(code, style: Theme.of(context).textTheme.bodySmall?.copyWith(fontFamily: 'JetBrainsMono')),
                  if (gift['recipient_contact'] != null) Text(gift['recipient_contact'].toString(), style: Theme.of(context).textTheme.bodySmall),
                ],
              ),
            ),
            if (status.isNotEmpty) Text(status, style: Theme.of(context).textTheme.bodySmall),
          ],
        ),
      ),
    );
  }
}

class GiftRedeemScreen extends ConsumerStatefulWidget {
  const GiftRedeemScreen({super.key, this.code});

  final String? code;

  @override
  ConsumerState<GiftRedeemScreen> createState() => _GiftRedeemScreenState();
}

class _GiftRedeemScreenState extends ConsumerState<GiftRedeemScreen> {
  late final TextEditingController _code = TextEditingController(text: widget.code ?? '');
  bool _busy = false;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _redeem() async {
    if (_code.text.trim().isEmpty) return;
    setState(() => _busy = true);
    try {
      await ref.read(billingRepositoryProvider).redeemGift(_code.text.trim());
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
    return Scaffold(
      appBar: AppBar(title: Text(l10n.redeemGift)),
      body: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            TextField(
              controller: _code,
              textCapitalization: TextCapitalization.characters,
              decoration: InputDecoration(labelText: context.isBengali ? 'উপহার কোড' : 'Gift code'),
            ),
            const SizedBox(height: 14),
            LoadingButton(label: l10n.redeemGift, loading: _busy, onPressed: _redeem, icon: Icons.redeem_rounded),
          ],
        ),
      ),
    );
  }
}
