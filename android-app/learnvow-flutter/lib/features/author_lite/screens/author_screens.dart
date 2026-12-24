import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../account/data/account_repository.dart';
import '../../account/models/account_models.dart';
import '../../auth/data/session_controller.dart';

String _webBase(WidgetRef ref) {
  return ref.read(appConfigProvider).apiBaseUrl.replaceFirst(RegExp(r'/api/v1/?$'), '');
}

Future<void> _openWeb(WidgetRef ref, String path) async {
  final uri = Uri.parse('${_webBase(ref)}$path');
  await launchUrl(uri, mode: LaunchMode.externalApplication);
}

class AuthorDashboardScreen extends ConsumerStatefulWidget {
  const AuthorDashboardScreen({super.key});

  @override
  ConsumerState<AuthorDashboardScreen> createState() => _AuthorDashboardScreenState();
}

class _AuthorDashboardScreenState extends ConsumerState<AuthorDashboardScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).authorDashboard();
  }

  void _reload() => setState(() => _future = ref.read(accountRepositoryProvider).authorDashboard());

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final user = ref.watch(currentUserProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.authorStudio)),
      body: user?.isAuthor != true
          ? AppEmptyView(
              title: l10n.featureUnavailable,
              subtitle: l10n.applyAuthor,
              action: FilledButton(onPressed: () => _openWeb(ref, '/author/apply'), child: Text(l10n.applyAuthor)),
            )
          : FutureBuilder<Map<String, dynamic>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
                if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
                final data = snapshot.data!;
                final author = asMap(data['author']);
                final today = asMap(data['sales_today']);
                final month = asMap(data['sales_month']);
                final earnings = asMap(data['earnings']);
                final books = data['books'] as List? ?? const [];
                return ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    InfoCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(author['pen_name']?.toString() ?? l10n.authorStudio, style: Theme.of(context).textTheme.headlineMedium),
                          const SizedBox(height: 4),
                          Text('${l10n.statusLabel}: ${author['status'] ?? ''}', style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    Wrap(
                      spacing: 12,
                      runSpacing: 12,
                      children: [
                        _Kpi(label: context.isBengali ? 'আজকের বিক্রি' : 'Sales today', value: '${today['count'] ?? 0} · ${moneyText(context, (today['net_poisha'] as num?)?.toInt() ?? 0)}'),
                        _Kpi(label: context.isBengali ? 'এ মাসের বিক্রি' : 'Sales this month', value: '${month['count'] ?? 0} · ${moneyText(context, (month['net_poisha'] as num?)?.toInt() ?? 0)}'),
                        _Kpi(label: l10n.availableBalance, value: moneyText(context, (earnings['available_poisha'] as num?)?.toInt() ?? 0)),
                        _Kpi(label: context.isBengali ? 'লাইফটাইম নেট' : 'Lifetime net', value: moneyText(context, (earnings['lifetime_net_poisha'] as num?)?.toInt() ?? 0)),
                        _Kpi(label: context.isBengali ? 'মোট বই' : 'Total books', value: '${books.length}'),
                      ],
                    ),
                    const SizedBox(height: 16),
                    InfoCard(
                      padding: EdgeInsets.zero,
                      child: Column(
                        children: [
                          ListTile(leading: const Icon(Icons.library_books_outlined), title: Text(context.isBengali ? 'আমার বই' : 'My books'), trailing: const Icon(Icons.chevron_right_rounded), onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AuthorBooksScreen()))),
                          const Divider(height: 1),
                          ListTile(leading: const Icon(Icons.payments_outlined), title: Text(l10n.earnings), trailing: const Icon(Icons.chevron_right_rounded), onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AuthorEarningsScreen()))),
                          const Divider(height: 1),
                          ListTile(leading: const Icon(Icons.request_quote_outlined), title: Text(l10n.payouts), trailing: const Icon(Icons.chevron_right_rounded), onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AuthorPayoutsScreen()))),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    OutlinedButton.icon(
                      onPressed: () => _openWeb(ref, '/author'),
                      icon: const Icon(Icons.open_in_browser_rounded),
                      label: Text(context.isBengali ? 'ওয়েবে অথর স্টুডিও খুলুন (আপলোড/সম্পাদনা)' : 'Open Author Studio on web (upload/edit)'),
                    ),
                  ],
                );
              },
            ),
    );
  }
}

class _Kpi extends StatelessWidget {
  const _Kpi({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 170,
      child: InfoCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(label, style: Theme.of(context).textTheme.bodySmall),
            const SizedBox(height: 4),
            Text(value, style: Theme.of(context).textTheme.titleLarge?.copyWith(color: Theme.of(context).colorScheme.primary)),
          ],
        ),
      ),
    );
  }
}

class AuthorBooksScreen extends ConsumerStatefulWidget {
  const AuthorBooksScreen({super.key});

  @override
  ConsumerState<AuthorBooksScreen> createState() => _AuthorBooksScreenState();
}

class _AuthorBooksScreenState extends ConsumerState<AuthorBooksScreen> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).authorBooks();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(
        title: Text(context.isBengali ? 'আমার বই' : 'My books'),
        actions: [
          IconButton(
            tooltip: context.isBengali ? 'ওয়েবে সম্পাদনা' : 'Edit on web',
            onPressed: () => _openWeb(ref, '/author/books'),
            icon: const Icon(Icons.open_in_browser_rounded),
          ),
        ],
      ),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: () => setState(() => _future = ref.read(accountRepositoryProvider).authorBooks()));
          final books = snapshot.data ?? const [];
          if (books.isEmpty) return AppEmptyView(title: l10n.emptyBooks, icon: Icons.library_books_outlined);
          return ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: books.length,
            separatorBuilder: (_, __) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final book = books[index];
              final isFree = book['is_free'] == true;
              final status = book['status']?.toString() ?? 'draft';
              return InfoCard(
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(book['title']?.toString() ?? '', style: Theme.of(context).textTheme.titleMedium),
                          const SizedBox(height: 4),
                          Text(
                            '${book['book_type'] ?? 'ebook'} · ${isFree ? l10n.free : moneyText(context, (book['price_bdt'] as num?)?.toInt() ?? 0)}',
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ],
                      ),
                    ),
                    Text(status, style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w600, fontSize: 12)),
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class AuthorEarningsScreen extends ConsumerStatefulWidget {
  const AuthorEarningsScreen({super.key});

  @override
  ConsumerState<AuthorEarningsScreen> createState() => _AuthorEarningsScreenState();
}

class _AuthorEarningsScreenState extends ConsumerState<AuthorEarningsScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).authorEarnings();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.earnings)),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: () => setState(() => _future = ref.read(accountRepositoryProvider).authorEarnings()));
          final data = snapshot.data!;
          final sales = asMapList(data['sale_ledger']);
          final reads = asMapList(data['subscription_read_ledger']);
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.availableBalance, style: Theme.of(context).textTheme.bodySmall),
                    Text(moneyText(context, (data['available_balance_poisha'] as num?)?.toInt() ?? 0), style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: Theme.of(context).colorScheme.primary)),
                    const SizedBox(height: 4),
                    Text('${context.isBengali ? 'রেভিনিউ শেয়ার' : 'Revenue share'}: ${data['revenue_share_pct'] ?? 80}%', style: Theme.of(context).textTheme.bodySmall),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              Text(context.isBengali ? 'বিক্রির লেজার' : 'Sale ledger', style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 6),
              if (sales.isEmpty) Text(context.isBengali ? 'কোনো বিক্রি নেই।' : 'No sales yet.', style: Theme.of(context).textTheme.bodySmall),
              ...sales.take(30).map((entry) => _LedgerTile(entry: entry)),
              const SizedBox(height: 14),
              Text(context.isBengali ? 'সাবস্ক্রিপশন পাঠ লেজার' : 'Subscription read ledger', style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 6),
              if (reads.isEmpty) Text(context.isBengali ? 'কোনো পাঠ নেই।' : 'No reads yet.', style: Theme.of(context).textTheme.bodySmall),
              ...reads.take(30).map((entry) => _LedgerTile(entry: entry)),
            ],
          );
        },
      ),
    );
  }
}

class _LedgerTile extends StatelessWidget {
  const _LedgerTile({required this.entry});

  final Map<String, dynamic> entry;

  @override
  Widget build(BuildContext context) {
    final net = (entry['net_poisha'] ?? entry['amount_poisha'] ?? entry['net_amount_poisha'] ?? 0) as num;
    final title = entry['book_title']?.toString() ?? (entry['book'] is Map ? (entry['book'] as Map)['title']?.toString() : null) ?? entry['source']?.toString() ?? entry['status']?.toString() ?? '';
    final date = entry['created_at']?.toString().split('T').first ?? '';
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: InfoCard(
        padding: const EdgeInsets.all(12),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: Theme.of(context).textTheme.bodyMedium),
                  if (date.isNotEmpty) Text(date, style: Theme.of(context).textTheme.bodySmall),
                ],
              ),
            ),
            Text(moneyText(context, net.toInt()), style: Theme.of(context).textTheme.labelLarge),
          ],
        ),
      ),
    );
  }
}

class AuthorPayoutsScreen extends ConsumerStatefulWidget {
  const AuthorPayoutsScreen({super.key});

  @override
  ConsumerState<AuthorPayoutsScreen> createState() => _AuthorPayoutsScreenState();
}

class _AuthorPayoutsScreenState extends ConsumerState<AuthorPayoutsScreen> {
  late Future<Map<String, dynamic>> _future;
  final _amount = TextEditingController();
  final _notes = TextEditingController();
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).authorPayouts();
  }

  @override
  void dispose() {
    _amount.dispose();
    _notes.dispose();
    super.dispose();
  }

  void _reload() => setState(() => _future = ref.read(accountRepositoryProvider).authorPayouts());

  Future<void> _request() async {
    final taka = int.tryParse(_amount.text.trim());
    if (taka == null || taka <= 0) {
      showAppSnack(context, context.l10n.enterValidValue, error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      await ref.read(accountRepositoryProvider).requestPayout(amountPoisha: taka * 100, notes: _notes.text);
      if (!mounted) return;
      _amount.clear();
      _notes.clear();
      showAppSnack(context, context.l10n.success);
      _reload();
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
      appBar: AppBar(title: Text(l10n.payouts)),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final data = snapshot.data!;
          final available = (data['available_balance_poisha'] as num?)?.toInt() ?? 0;
          final minimum = (data['min_payout_poisha'] as num?)?.toInt() ?? 50000;
          final payouts = asMapList(data['data']);
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.availableBalance, style: Theme.of(context).textTheme.bodySmall),
                    Text(moneyText(context, available), style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: Theme.of(context).colorScheme.primary)),
                    const SizedBox(height: 4),
                    Text('${l10n.minimumPayout}: ${moneyText(context, minimum)}', style: Theme.of(context).textTheme.bodySmall),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              TextField(controller: _amount, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: '${l10n.amount} (৳)')),
              const SizedBox(height: 10),
              TextField(controller: _notes, maxLines: 2, decoration: InputDecoration(labelText: l10n.notes)),
              const SizedBox(height: 12),
              LoadingButton(label: l10n.requestPayout, loading: _busy, onPressed: _request, icon: Icons.request_quote_outlined),
              const SizedBox(height: 20),
              Text(l10n.payouts, style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 8),
              if (payouts.isEmpty)
                Text(context.isBengali ? 'কোনো পে-আউট অনুরোধ নেই।' : 'No payout requests yet.', style: Theme.of(context).textTheme.bodySmall)
              else
                ...payouts.map(
                  (payout) => Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: InfoCard(
                      padding: const EdgeInsets.all(12),
                      child: Row(
                        children: [
                          Expanded(child: Text(payout['status']?.toString() ?? '')),
                          Text(moneyText(context, (payout['amount_poisha'] as num?)?.toInt() ?? 0)),
                        ],
                      ),
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}

class AuthorApplicationScreen extends ConsumerStatefulWidget {
  const AuthorApplicationScreen({super.key});

  @override
  ConsumerState<AuthorApplicationScreen> createState() => _AuthorApplicationScreenState();
}

class _AuthorApplicationScreenState extends ConsumerState<AuthorApplicationScreen> {
  late Future<AuthorApplicationData> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).authorApplication();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.applyAuthor)),
      body: FutureBuilder<AuthorApplicationData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: () => setState(() => _future = ref.read(accountRepositoryProvider).authorApplication()));
          final data = snapshot.data!;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(l10n.applicationStatus, style: Theme.of(context).textTheme.titleMedium),
                    const SizedBox(height: 8),
                    Text(data.status ?? (context.isBengali ? 'কোনো আবেদন নেই' : 'No application yet'), style: Theme.of(context).textTheme.headlineMedium?.copyWith(color: Theme.of(context).colorScheme.primary)),
                    if (data.rejectionReason != null && data.rejectionReason!.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      Text(data.rejectionReason!, style: const TextStyle(color: AppColors.error)),
                    ],
                    if (data.submittedAt != null) Text(data.submittedAt!.toLocal().toString().split(' ').first, style: Theme.of(context).textTheme.bodySmall),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              if (data.status != 'pending')
                FilledButton.icon(
                  onPressed: () => _openWeb(ref, '/author/apply'),
                  icon: const Icon(Icons.open_in_browser_rounded),
                  label: Text(l10n.applyAuthor),
                ),
              const SizedBox(height: 8),
              Text(
                context.isBengali ? 'লেখক আবেদন, KYC ও বই আপলোড ওয়েবসাইটের অথর স্টুডিও থেকে সম্পন্ন হয়।' : 'Author applications, KYC and book uploads are completed in Author Studio on the website.',
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ],
          );
        },
      ),
    );
  }
}
