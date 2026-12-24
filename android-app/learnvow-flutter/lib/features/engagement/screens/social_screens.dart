import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/l10n/bn_numeral.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/services/health_service.dart';
import '../../../core/services/push_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../account/data/account_repository.dart';
import '../../account/models/account_models.dart';
import '../data/engagement_repository.dart';

class NotificationsScreen extends ConsumerStatefulWidget {
  const NotificationsScreen({super.key});

  @override
  ConsumerState<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends ConsumerState<NotificationsScreen> {
  late Future<NotificationInbox> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).notifications();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).notifications());

  Future<void> _open(AppNotification item) async {
    try {
      if (item.isUnread) {
        await ref.read(engagementRepositoryProvider).markNotificationRead(item.id);
      }
    } catch (_) {}
    if (!mounted) return;
    final route = routeFromUrl(item.actionUrl);
    if (route != null) {
      context.push(route);
    } else if (item.actionUrl != null && item.actionUrl!.startsWith('http')) {
      final uri = Uri.tryParse(item.actionUrl!);
      if (uri != null) await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
    _reload();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.notifications),
        actions: [
          TextButton(
            onPressed: () async {
              try {
                await ref.read(engagementRepositoryProvider).markAllNotificationsRead();
                if (mounted) _reload();
              } catch (error) {
                if (context.mounted) showAppSnack(context, friendlyError(context, error), error: true);
              }
            },
            child: Text(context.isBengali ? 'সব পড়া হয়েছে' : 'Mark all read'),
          ),
        ],
      ),
      body: FutureBuilder<NotificationInbox>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final inbox = snapshot.data!;
          if (inbox.items.isEmpty) return AppEmptyView(title: l10n.notificationEmpty, icon: Icons.notifications_none_rounded);
          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: inbox.items.length,
              separatorBuilder: (_, __) => const SizedBox(height: 8),
              itemBuilder: (context, index) {
                final item = inbox.items[index];
                return InkWell(
                  borderRadius: BorderRadius.circular(14),
                  onTap: () => _open(item),
                  child: InfoCard(
                    color: item.isUnread ? Theme.of(context).colorScheme.primaryContainer : null,
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Icon(
                          item.isUnread ? Icons.notifications_active_rounded : Icons.notifications_none_rounded,
                          color: item.isUnread ? Theme.of(context).colorScheme.primary : AppColors.inkMuted,
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(item.title, style: Theme.of(context).textTheme.titleMedium),
                              if (item.body.isNotEmpty) Padding(padding: const EdgeInsets.only(top: 4), child: Text(item.body, style: Theme.of(context).textTheme.bodyMedium)),
                              if (item.createdAt != null)
                                Padding(
                                  padding: const EdgeInsets.only(top: 4),
                                  child: Text(item.createdAt!.toLocal().toString().split('.').first, style: Theme.of(context).textTheme.bodySmall),
                                ),
                            ],
                          ),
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

class ReferralsScreen extends ConsumerStatefulWidget {
  const ReferralsScreen({super.key});

  @override
  ConsumerState<ReferralsScreen> createState() => _ReferralsScreenState();
}

class _ReferralsScreenState extends ConsumerState<ReferralsScreen> {
  late Future<ReferralData> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).referrals();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).referrals());

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.referEarn)),
      body: FutureBuilder<ReferralData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final data = snapshot.data!;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                color: Theme.of(context).colorScheme.primaryContainer,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      context.isBengali ? 'আপনার রেফারেল কোড' : 'Your referral code',
                      style: Theme.of(context).textTheme.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.onPrimaryContainer),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      data.referralCode,
                      style: Theme.of(context).textTheme.headlineMedium?.copyWith(fontFamily: 'JetBrainsMono', color: Theme.of(context).colorScheme.onPrimaryContainer),
                    ),
                    const SizedBox(height: 10),
                    Wrap(
                      spacing: 8,
                      children: [
                        FilledButton.icon(
                          onPressed: () async {
                            await Clipboard.setData(ClipboardData(text: data.inviteUrl));
                            if (context.mounted) showAppSnack(context, context.l10n.copied);
                          },
                          icon: const Icon(Icons.copy_rounded),
                          label: Text(l10n.copy),
                        ),
                        OutlinedButton.icon(
                          onPressed: () => shareLink(data.inviteUrl, text: context.l10n.appName),
                          icon: const Icon(Icons.share_outlined),
                          label: Text(l10n.share),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              Wrap(
                spacing: 10,
                runSpacing: 10,
                children: [
                  _InfoPill(label: context.isBengali ? 'মাসিক ব্যবহার' : 'Monthly used', value: '${BnNumeral.convert(data.monthlyUsed)}/${BnNumeral.convert(data.monthlyCap)}'),
                  _InfoPill(label: context.isBengali ? 'মোট সফল' : 'Total rewarded', value: BnNumeral.convert(data.totalRewarded)),
                  _InfoPill(label: context.isBengali ? 'বোনাস দিন' : 'Bonus days', value: BnNumeral.convert(data.totalBonusDays)),
                ],
              ),
              const SizedBox(height: 18),
              Text(
                context.isBengali
                    ? 'বন্ধু সাইনআপ করলে দুজনেই ${BnNumeral.convert(data.rewardDays)} দিন প্রিমিয়াম পাবেন।'
                    : 'When a friend signs up with your code, you both get ${data.rewardDays} days of Premium.',
                style: Theme.of(context).textTheme.bodyMedium,
              ),
              const SizedBox(height: 14),
              Text(context.isBengali ? 'রেফারেল তালিকা' : 'Referrals', style: Theme.of(context).textTheme.titleLarge),
              const SizedBox(height: 6),
              if (data.referrals.isEmpty)
                Text(context.isBengali ? 'এখনো কোনো রেফারেল নেই।' : 'No referrals yet.', style: Theme.of(context).textTheme.bodySmall)
              else
                ...data.referrals.map((item) {
                  final referee = item['referee'];
                  final name = referee is Map ? referee['name']?.toString() ?? '' : '';
                  return ListTile(
                    contentPadding: EdgeInsets.zero,
                    leading: const Icon(Icons.person_add_alt_1_rounded),
                    title: Text(name.isEmpty ? (context.isBengali ? 'বন্ধু' : 'Friend') : name),
                    trailing: Text(item['status']?.toString() ?? '', style: Theme.of(context).textTheme.bodySmall),
                  );
                }),
            ],
          );
        },
      ),
    );
  }
}

class _InfoPill extends StatelessWidget {
  const _InfoPill({required this.label, required this.value});

  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 108,
      child: InfoCard(
        padding: const EdgeInsets.all(12),
        child: Column(
          children: [
            Text(value, style: Theme.of(context).textTheme.titleLarge?.copyWith(color: Theme.of(context).colorScheme.primary)),
            const SizedBox(height: 2),
            Text(label, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodySmall),
          ],
        ),
      ),
    );
  }
}

class ClubsScreen extends ConsumerStatefulWidget {
  const ClubsScreen({super.key});

  @override
  ConsumerState<ClubsScreen> createState() => _ClubsScreenState();
}

class _ClubsScreenState extends ConsumerState<ClubsScreen> {
  late Future<List<ClubModel>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).clubs();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).clubs());

  Future<void> _create() async {
    final name = TextEditingController();
    final description = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.bookClubs),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: name, decoration: InputDecoration(labelText: context.l10n.name)),
            const SizedBox(height: 8),
            TextField(controller: description, decoration: InputDecoration(labelText: context.l10n.description)),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.create)),
        ],
      ),
    );
    if (ok == true && name.text.trim().isNotEmpty) {
      try {
        await ref.read(engagementRepositoryProvider).createClub(name: name.text, description: description.text);
        if (mounted) _reload();
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    name.dispose();
    description.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final enabled = ref.watch(healthProvider).value?.feature('reading_circles') ?? true;
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.bookClubs)),
      floatingActionButton: enabled
          ? FloatingActionButton.extended(onPressed: _create, icon: const Icon(Icons.add_rounded), label: Text(context.l10n.create))
          : null,
      body: !enabled
          ? AppEmptyView(title: context.l10n.featureUnavailable, icon: Icons.groups_outlined)
          : FutureBuilder<List<ClubModel>>(
              future: _future,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
                if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
                final clubs = snapshot.data ?? const [];
                if (clubs.isEmpty) return AppEmptyView(title: context.l10n.bookClubs, icon: Icons.groups_outlined);
                return ListView.separated(
                  padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
                  itemCount: clubs.length,
                  separatorBuilder: (_, __) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final club = clubs[index];
                    return InkWell(
                      borderRadius: BorderRadius.circular(14),
                      onTap: () => context.push('/clubs/${club.slug}'),
                      child: InfoCard(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(child: Text(club.name, style: Theme.of(context).textTheme.titleMedium)),
                                Text('${BnNumeral.convert(club.membersCount)} ${context.isBengali ? 'সদস্য' : 'members'}', style: Theme.of(context).textTheme.bodySmall),
                              ],
                            ),
                            if (club.description != null && club.description!.isNotEmpty)
                              Padding(padding: const EdgeInsets.only(top: 4), child: Text(club.description!, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodyMedium)),
                            if (club.bookTitle != null)
                              Padding(padding: const EdgeInsets.only(top: 4), child: Text(club.bookTitle!, style: Theme.of(context).textTheme.bodySmall?.copyWith(color: Theme.of(context).colorScheme.primary))),
                          ],
                        ),
                      ),
                    );
                  },
                );
              },
            ),
    );
  }
}

class ClubDetailScreen extends ConsumerStatefulWidget {
  const ClubDetailScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<ClubDetailScreen> createState() => _ClubDetailScreenState();
}

class _ClubDetailScreenState extends ConsumerState<ClubDetailScreen> {
  late Future<ClubDetailData> _future;
  final _post = TextEditingController();
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(engagementRepositoryProvider).club(widget.slug);
  }

  @override
  void dispose() {
    _post.dispose();
    super.dispose();
  }

  void _reload() => setState(() => _future = ref.read(engagementRepositoryProvider).club(widget.slug));

  Future<void> _membership(Future<void> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
      if (mounted) _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _sendPost() async {
    if (_post.text.trim().isEmpty) return;
    setState(() => _busy = true);
    try {
      await ref.read(engagementRepositoryProvider).postToClub(widget.slug, _post.text);
      if (!mounted) return;
      _post.clear();
      _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.l10n.bookClubs)),
      body: FutureBuilder<ClubDetailData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final data = snapshot.data!;
          return Column(
            children: [
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Text(data.club.name, style: Theme.of(context).textTheme.headlineMedium),
                    if (data.club.description != null && data.club.description!.isNotEmpty)
                      Padding(padding: const EdgeInsets.only(top: 6), child: Text(data.club.description!, style: Theme.of(context).textTheme.bodyMedium)),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        FilledButton.tonal(
                          onPressed: _busy ? null : () => _membership(() => ref.read(engagementRepositoryProvider).joinClub(widget.slug)),
                          child: Text(context.isBengali ? 'যোগ দিন' : 'Join'),
                        ),
                        const SizedBox(width: 8),
                        OutlinedButton(
                          onPressed: _busy ? null : () => _membership(() => ref.read(engagementRepositoryProvider).leaveClub(widget.slug)),
                          child: Text(context.isBengali ? 'ছেড়ে দিন' : 'Leave'),
                        ),
                      ],
                    ),
                    const SizedBox(height: 18),
                    Text(context.isBengali ? 'আলোচনা' : 'Discussion', style: Theme.of(context).textTheme.titleLarge),
                    const SizedBox(height: 8),
                    if (data.posts.isEmpty)
                      Text(context.isBengali ? 'এখনো কোনো পোস্ট নেই।' : 'No posts yet.', style: Theme.of(context).textTheme.bodySmall)
                    else
                      ...data.posts.map(
                        (post) => Padding(
                          padding: const EdgeInsets.only(bottom: 8),
                          child: InfoCard(
                            padding: const EdgeInsets.all(12),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(post.userName ?? '', style: Theme.of(context).textTheme.labelLarge),
                                const SizedBox(height: 4),
                                Text(post.body, style: Theme.of(context).textTheme.bodyMedium),
                              ],
                            ),
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              SafeArea(
                top: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 6, 12, 10),
                  child: Row(
                    children: [
                      Expanded(child: TextField(controller: _post, decoration: InputDecoration(labelText: context.l10n.message))),
                      const SizedBox(width: 8),
                      IconButton.filled(onPressed: _busy ? null : _sendPost, icon: const Icon(Icons.send_rounded)),
                    ],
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
