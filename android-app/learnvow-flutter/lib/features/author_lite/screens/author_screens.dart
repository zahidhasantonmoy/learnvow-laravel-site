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
                          ListTile(leading: const Icon(Icons.auto_graph_outlined), title: Text(context.isBengali ? 'রিডিং শেয়ার' : 'Reading shares'), subtitle: Text(context.isBengali ? 'সাবস্ক্রিপশন পুল থেকে মাসিক আয়' : 'Monthly share of the subscription pool'), trailing: const Icon(Icons.chevron_right_rounded), onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AuthorReadingSharesScreen()))),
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

  Future<void> _shareStatement(int payoutId) async {
    try {
      await ref.read(accountRepositoryProvider).shareAuthorPayoutStatement(payoutId);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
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
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(payout['status']?.toString() ?? ''),
                                if (payout['created_at'] != null)
                                  Text(
                                    digitsText(context, payout['created_at'].toString().split('T').first),
                                    style: Theme.of(context).textTheme.bodySmall,
                                  ),
                              ],
                            ),
                          ),
                          Text(moneyText(context, (payout['amount_poisha'] as num?)?.toInt() ?? 0)),
                          if (payout['id'] is num)
                            IconButton(
                              tooltip: context.isBengali ? 'স্টেটমেন্ট' : 'Statement',
                              icon: const Icon(Icons.picture_as_pdf_outlined),
                              onPressed: () => _shareStatement((payout['id'] as num).toInt()),
                            ),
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

/// Monthly subscription reading-share pool for the author.
///
/// The Author Lite spec lists "monthly reading shares" alongside earnings and
/// payouts, and `AccountRepository.authorReadingShares()` was already written,
/// but nothing ever called it and no route reached a screen. This is that screen.
class AuthorReadingSharesScreen extends ConsumerStatefulWidget {
  const AuthorReadingSharesScreen({super.key});

  @override
  ConsumerState<AuthorReadingSharesScreen> createState() => _AuthorReadingSharesScreenState();
}

class _AuthorReadingSharesScreenState extends ConsumerState<AuthorReadingSharesScreen> {
  late DateTime _month;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    _month = DateTime(now.year, now.month);
    _future = _load();
  }

  String get _monthParam =>
      '${_month.year.toString().padLeft(4, '0')}-${_month.month.toString().padLeft(2, '0')}';

  Future<Map<String, dynamic>> _load() =>
      ref.read(accountRepositoryProvider).authorReadingShares(month: _monthParam);

  void _reload() => setState(() => _future = _load());

  bool get _canGoNext {
    final now = DateTime.now();
    return _month.isBefore(DateTime(now.year, now.month));
  }

  void _shift(int delta) {
    setState(() {
      _month = DateTime(_month.year, _month.month + delta);
      _future = _load();
    });
  }

  String _monthLabel() {
    const en = [
      'January', 'February', 'March', 'April', 'May', 'June',
      'July', 'August', 'September', 'October', 'November', 'December',
    ];
    const bn = [
      'জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন',
      'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর',
    ];
    final name = context.isBengali ? bn[_month.month - 1] : en[_month.month - 1];
    return '$name ${digitsText(context, _month.year)}';
  }

  @override
  Widget build(BuildContext context) {
    final bn = context.isBengali;
    return Scaffold(
      appBar: AppBar(title: Text(bn ? 'রিডিং শেয়ার' : 'Reading shares')),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          final header = Row(
            children: [
              IconButton(
                onPressed: () => _shift(-1),
                icon: const Icon(Icons.chevron_left_rounded),
                tooltip: bn ? 'আগের মাস' : 'Previous month',
              ),
              Expanded(
                child: Text(
                  _monthLabel(),
                  textAlign: TextAlign.center,
                  style: Theme.of(context).textTheme.titleMedium,
                ),
              ),
              IconButton(
                onPressed: _canGoNext ? () => _shift(1) : null,
                icon: const Icon(Icons.chevron_right_rounded),
                tooltip: bn ? 'পরের মাস' : 'Next month',
              ),
            ],
          );

          if (snapshot.connectionState == ConnectionState.waiting) {
            return Column(children: [header, const Expanded(child: Center(child: CircularProgressIndicator()))]);
          }
          if (snapshot.hasError) {
            return Column(
              children: [
                header,
                Expanded(child: AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload)),
              ],
            );
          }

          final data = snapshot.data!;
          final pool = asMap(data['pool']);
          final ledger = asMapList(data['ledger']);
          final estimated = (pool['estimated_poisha'] as num?)?.toInt() ?? 0;
          final authorPool = (pool['author_pool_poisha'] as num?)?.toInt() ?? 0;
          final netRevenue = (pool['subscription_net_revenue_poisha'] as num?)?.toInt() ?? 0;
          final minutes = (pool['author_qualifying_minutes'] as num?)?.toInt() ?? 0;
          final sharePercent = pool['share_percent_display']?.toString() ?? '0.00%';

          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              header,
              const SizedBox(height: 8),
              InfoCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      bn ? 'এই মাসের আনুমানিক আয়' : 'Estimated earning this month',
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                    Text(
                      moneyText(context, estimated),
                      style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                            color: Theme.of(context).colorScheme.primary,
                          ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      bn
                          ? 'মাস শেষ না হওয়া পর্যন্ত এটি চূড়ান্ত নয়।'
                          : 'Not final until the month closes.',
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: _ShareStat(
                      label: bn ? 'আপনার শেয়ার' : 'Your share',
                      value: digitsText(context, sharePercent),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _ShareStat(
                      label: bn ? 'যোগ্য পাঠ (মিনিট)' : 'Qualifying minutes',
                      value: digitsText(context, minutes),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: _ShareStat(
                      label: bn ? 'মোট লেখক পুল' : 'Total author pool',
                      value: moneyText(context, authorPool),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _ShareStat(
                      label: bn ? 'নিট সাবস্ক্রিপশন আয়' : 'Net subscription revenue',
                      value: moneyText(context, netRevenue),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              InfoCard(
                child: Text(
                  bn
                      ? 'একটি পাঠ তখনই গণনা হয় যখন পাঠক কমপক্ষে ১০ মিনিট পড়েন অথবা বইয়ের ১০% শেষ করেন। সাবস্ক্রিপশন আয়ের ৮০% (ফি বাদে) পড়ার সময় অনুযায়ী লেখকদের মধ্যে ভাগ হয়, প্রতি মাসে একবার।'
                      : 'A read counts once the reader spends at least 10 minutes or finishes 10% of the book. 80% of subscription revenue after fees is shared by reading time, paid out monthly.',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ),
              const SizedBox(height: 18),
              Text(
                bn ? 'পাঠ লেজার' : 'Read ledger',
                style: Theme.of(context).textTheme.titleLarge,
              ),
              const SizedBox(height: 6),
              if (ledger.isEmpty)
                Text(
                  bn ? 'এই মাসে কোনো যোগ্য পাঠ নেই।' : 'No qualifying reads yet.',
                  style: Theme.of(context).textTheme.bodySmall,
                )
              else
                ...ledger.take(50).map((entry) => _LedgerTile(entry: entry)),
            ],
          );
        },
      ),
    );
  }
}

class _ShareStat extends StatelessWidget {
  const _ShareStat({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return InfoCard(
      padding: const EdgeInsets.all(12),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: Theme.of(context).textTheme.bodySmall),
          const SizedBox(height: 2),
          Text(value, style: Theme.of(context).textTheme.titleMedium),
        ],
      ),
    );
  }
}
