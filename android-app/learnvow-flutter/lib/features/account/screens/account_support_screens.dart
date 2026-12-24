import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:webview_flutter/webview_flutter.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../audiobook/data/audio_handler.dart';
import '../../auth/data/session_controller.dart';
import '../../reader/data/offline_download_service.dart';
import '../data/account_repository.dart';
import '../models/account_models.dart';

class ProfileScreen extends ConsumerStatefulWidget {
  const ProfileScreen({super.key});

  @override
  ConsumerState<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends ConsumerState<ProfileScreen> {
  final _name = TextEditingController();
  final _country = TextEditingController();
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    final user = ref.read(currentUserProvider);
    _name.text = user?.name ?? '';
    _country.text = user?.country ?? '';
  }

  @override
  void dispose() {
    _name.dispose();
    _country.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_name.text.trim().isEmpty) return;
    setState(() => _busy = true);
    try {
      await ref.read(accountRepositoryProvider).updateProfile(name: _name.text, country: _country.text);
      await ref.read(sessionProvider.notifier).refresh();
      if (mounted) showAppSnack(context, context.l10n.changesSaved);
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _changePassword() async {
    final current = TextEditingController();
    final next = TextEditingController();
    final confirm = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.changePassword),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: current, obscureText: true, decoration: InputDecoration(labelText: context.l10n.currentPassword)),
              const SizedBox(height: 8),
              TextField(controller: next, obscureText: true, decoration: InputDecoration(labelText: context.l10n.newPassword)),
              const SizedBox(height: 8),
              TextField(controller: confirm, obscureText: true, decoration: InputDecoration(labelText: context.l10n.confirmPassword)),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.save)),
        ],
      ),
    );
    if (ok == true) {
      try {
        await ref.read(authRepositoryProvider).changePassword(
              currentPassword: current.text,
              password: next.text,
              passwordConfirmation: confirm.text,
            );
        if (mounted) showAppSnack(context, context.l10n.changesSaved);
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    current.dispose();
    next.dispose();
    confirm.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final user = ref.watch(currentUserProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.profile)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          InfoCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                TextField(controller: _name, decoration: InputDecoration(labelText: l10n.name)),
                const SizedBox(height: 10),
                TextField(controller: _country, textCapitalization: TextCapitalization.characters, decoration: InputDecoration(labelText: context.isBengali ? 'দেশ (২ অক্ষর)' : 'Country (2 letters)')),
                const SizedBox(height: 12),
                if (user?.email != null) Text('${l10n.email}: ${user!.email}', style: Theme.of(context).textTheme.bodySmall),
                if (user?.phone != null) Text('${l10n.phone}: ${user!.phone}', style: Theme.of(context).textTheme.bodySmall),
                const SizedBox(height: 12),
                LoadingButton(label: l10n.save, loading: _busy, onPressed: _save, icon: Icons.save_outlined),
              ],
            ),
          ),
          const SizedBox(height: 14),
          OutlinedButton.icon(
            onPressed: _changePassword,
            icon: const Icon(Icons.lock_reset_rounded),
            label: Text(l10n.changePassword),
          ),
          if (user != null && user.email != null && !user.emailVerified) ...[
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: () => context.push('/verify/email'),
              icon: const Icon(Icons.mark_email_unread_outlined),
              label: Text(l10n.verifyEmail),
            ),
          ],
          if (user != null && !user.phoneVerified) ...[
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: () => context.push('/verify/phone'),
              icon: const Icon(Icons.sms_outlined),
              label: Text(l10n.verifyPhone),
            ),
          ],
        ],
      ),
    );
  }
}

class DevicesScreen extends ConsumerStatefulWidget {
  const DevicesScreen({super.key});

  @override
  ConsumerState<DevicesScreen> createState() => _DevicesScreenState();
}

class _DevicesScreenState extends ConsumerState<DevicesScreen> {
  late Future<DeviceListData> _future;
  String? _currentId;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).devices();
    ref.read(deviceIdServiceProvider).getIdentity().then((identity) {
      if (mounted) setState(() => _currentId = identity.deviceId);
    }).catchError((_) {});
  }

  void _reload() => setState(() => _future = ref.read(accountRepositoryProvider).devices());

  Future<void> _revoke(DeviceModel device) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.revoke),
        content: Text(device.deviceName ?? device.deviceId),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.revoke)),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await ref.read(accountRepositoryProvider).revokeDevice(device.id);
      if (mounted) _reload();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.devices)),
      body: FutureBuilder<DeviceListData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final data = snapshot.data!;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              InfoCard(
                child: Text(
                  context.isBengali
                      ? 'সক্রিয় ডিভাইস: ${data.activeCount}/${data.maxDevices} (সর্বোচ্চ ৩টি)'
                      : 'Active devices: ${data.activeCount}/${data.maxDevices} (maximum 3)',
                  style: Theme.of(context).textTheme.titleMedium,
                ),
              ),
              const SizedBox(height: 12),
              ...data.devices.map((device) {
                final isCurrent = device.deviceId == _currentId;
                return Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: InfoCard(
                    child: Row(
                      children: [
                        Icon(device.platform == 'android' ? Icons.phone_android_rounded : Icons.devices_rounded),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(child: Text(device.deviceName ?? (context.isBengali ? 'ডিভাইস' : 'Device'), style: Theme.of(context).textTheme.titleMedium)),
                                  if (isCurrent)
                                    Text(l10n.currentDevice, style: Theme.of(context).textTheme.bodySmall?.copyWith(color: Theme.of(context).colorScheme.primary)),
                                ],
                              ),
                              Text('${device.platform} · ${device.deviceId}', maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall),
                              if (device.lastSeenAt != null) Text(device.lastSeenAt!.toLocal().toString().split('.').first, style: Theme.of(context).textTheme.bodySmall),
                            ],
                          ),
                        ),
                        if (device.isActive && !isCurrent)
                          TextButton(onPressed: () => _revoke(device), child: Text(l10n.revoke, style: const TextStyle(color: AppColors.error))),
                      ],
                    ),
                  ),
                );
              }),
            ],
          );
        },
      ),
    );
  }
}

class SupportListScreen extends ConsumerStatefulWidget {
  const SupportListScreen({super.key});

  @override
  ConsumerState<SupportListScreen> createState() => _SupportListScreenState();
}

class _SupportListScreenState extends ConsumerState<SupportListScreen> {
  late Future<List<SupportTicketModel>> _future;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).tickets();
  }

  void _reload() => setState(() => _future = ref.read(accountRepositoryProvider).tickets());

  Future<void> _create() async {
    final subject = TextEditingController();
    final message = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.newTicket),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: subject, decoration: InputDecoration(labelText: context.l10n.subject)),
            const SizedBox(height: 8),
            TextField(controller: message, maxLines: 4, decoration: InputDecoration(labelText: context.l10n.message)),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(dialogContext, true), child: Text(context.l10n.submit)),
        ],
      ),
    );
    if (ok == true && subject.text.trim().isNotEmpty && message.text.trim().isNotEmpty) {
      try {
        await ref.read(accountRepositoryProvider).createTicket(subject: subject.text, message: message.text);
        if (mounted) _reload();
      } catch (error) {
        if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
      }
    }
    subject.dispose();
    message.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.support)),
      floatingActionButton: FloatingActionButton.extended(onPressed: _create, icon: const Icon(Icons.add_rounded), label: Text(l10n.newTicket)),
      body: FutureBuilder<List<SupportTicketModel>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final tickets = snapshot.data ?? const [];
          if (tickets.isEmpty) return AppEmptyView(title: l10n.support, icon: Icons.support_agent_rounded);
          return ListView.separated(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 90),
            itemCount: tickets.length,
            separatorBuilder: (_, __) => const SizedBox(height: 10),
            itemBuilder: (context, index) {
              final ticket = tickets[index];
              return InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: () => context.push('/support/${ticket.id}').then((_) => _reload()),
                child: InfoCard(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(child: Text(ticket.subject, style: Theme.of(context).textTheme.titleMedium)),
                          Text(ticket.status, style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(ticket.ticketNumber, style: Theme.of(context).textTheme.bodySmall?.copyWith(fontFamily: 'JetBrainsMono')),
                      if (ticket.lastMessage != null)
                        Padding(padding: const EdgeInsets.only(top: 4), child: Text(ticket.lastMessage!, maxLines: 2, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.bodySmall)),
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

class SupportThreadScreen extends ConsumerStatefulWidget {
  const SupportThreadScreen({super.key, required this.id});

  final int id;

  @override
  ConsumerState<SupportThreadScreen> createState() => _SupportThreadScreenState();
}

class _SupportThreadScreenState extends ConsumerState<SupportThreadScreen> {
  late Future<SupportTicketModel> _future;
  final _reply = TextEditingController();
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = ref.read(accountRepositoryProvider).ticket(widget.id);
  }

  @override
  void dispose() {
    _reply.dispose();
    super.dispose();
  }

  void _reload() => setState(() => _future = ref.read(accountRepositoryProvider).ticket(widget.id));

  Future<void> _send() async {
    if (_reply.text.trim().isEmpty) return;
    setState(() => _busy = true);
    try {
      await ref.read(accountRepositoryProvider).replyTicket(widget.id, _reply.text);
      if (!mounted) return;
      _reply.clear();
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
      appBar: AppBar(title: Text(l10n.support)),
      body: FutureBuilder<SupportTicketModel>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) return const Center(child: CircularProgressIndicator());
          if (snapshot.hasError) return AppErrorView(message: friendlyError(context, snapshot.error!), onRetry: _reload);
          final ticket = snapshot.data!;
          return Column(
            children: [
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Text(ticket.subject, style: Theme.of(context).textTheme.titleLarge),
                    const SizedBox(height: 4),
                    Text('${ticket.ticketNumber} · ${ticket.status}', style: Theme.of(context).textTheme.bodySmall),
                    const SizedBox(height: 14),
                    ...ticket.messages.map((message) {
                      final mine = message.isFromReader;
                      return Align(
                        alignment: mine ? Alignment.centerRight : Alignment.centerLeft,
                        child: Container(
                          constraints: BoxConstraints(maxWidth: MediaQuery.of(context).size.width * 0.8),
                          margin: const EdgeInsets.only(bottom: 10),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: mine ? Theme.of(context).colorScheme.primaryContainer : Theme.of(context).colorScheme.surfaceContainerHighest,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(message.senderName ?? message.senderRole, style: Theme.of(context).textTheme.bodySmall),
                              const SizedBox(height: 4),
                              Text(message.body, style: Theme.of(context).textTheme.bodyMedium),
                            ],
                          ),
                        ),
                      );
                    }),
                  ],
                ),
              ),
              SafeArea(
                top: false,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(12, 6, 12, 10),
                  child: Row(
                    children: [
                      Expanded(child: TextField(controller: _reply, decoration: InputDecoration(labelText: l10n.reply))),
                      const SizedBox(width: 8),
                      IconButton.filled(onPressed: _busy ? null : _send, icon: const Icon(Icons.send_rounded)),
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

class ReportScreen extends ConsumerStatefulWidget {
  const ReportScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<ReportScreen> createState() => _ReportScreenState();
}

class _ReportScreenState extends ConsumerState<ReportScreen> {
  final _details = TextEditingController();
  final _evidence = TextEditingController();
  String _reason = 'copyright';
  bool _busy = false;

  @override
  void dispose() {
    _details.dispose();
    _evidence.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_details.text.trim().length < 15) {
      showAppSnack(context, context.l10n.enterValidValue, error: true);
      return;
    }
    setState(() => _busy = true);
    try {
      await ref.read(accountRepositoryProvider).reportBook(
            bookSlug: widget.slug,
            reason: _reason,
            details: _details.text,
            evidenceUrl: _evidence.text,
          );
      if (!mounted) return;
      showAppSnack(context, context.l10n.success);
      if (context.canPop()) context.pop();
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final reasons = <String, String>{
      'copyright': context.isBengali ? 'কপিরাইট লঙ্ঘন' : 'Copyright violation',
      'abuse': context.isBengali ? 'অপব্যবহার' : 'Abuse',
      'inappropriate': context.isBengali ? 'অনুপযুক্ত কন্টেন্ট' : 'Inappropriate content',
      'typo': context.isBengali ? 'টাইপো বা ত্রুটি' : 'Typo or error',
      'other': context.isBengali ? 'অন্যান্য' : 'Other',
    };
    return Scaffold(
      appBar: AppBar(title: Text(l10n.report)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          DropdownButtonFormField<String>(
            value: _reason,
            decoration: InputDecoration(labelText: l10n.reason),
            items: reasons.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))).toList(),
            onChanged: (value) => setState(() => _reason = value ?? 'other'),
          ),
          const SizedBox(height: 12),
          TextField(controller: _details, maxLines: 5, decoration: InputDecoration(labelText: l10n.details)),
          const SizedBox(height: 12),
          TextField(controller: _evidence, keyboardType: TextInputType.url, decoration: InputDecoration(labelText: l10n.evidenceUrl)),
          const SizedBox(height: 16),
          LoadingButton(label: l10n.submit, loading: _busy, onPressed: _submit, icon: Icons.flag_outlined),
        ],
      ),
    );
  }
}

class DeleteAccountScreen extends ConsumerStatefulWidget {
  const DeleteAccountScreen({super.key});

  @override
  ConsumerState<DeleteAccountScreen> createState() => _DeleteAccountScreenState();
}

class _DeleteAccountScreenState extends ConsumerState<DeleteAccountScreen> {
  final _confirm = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _delete() async {
    final second = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(context.l10n.deleteAccount),
        content: Text(context.l10n.deleteAccountWarning),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dialogContext, false), child: Text(context.l10n.cancel)),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.error),
            onPressed: () => Navigator.pop(dialogContext, true),
            child: Text(context.l10n.deleteAccount),
          ),
        ],
      ),
    );
    if (second != true) return;
    setState(() => _busy = true);
    try {
      try {
        await ref.read(audioHandlerProvider).stop();
      } catch (_) {}
      await ref.read(sessionProvider.notifier).deleteAccount();
      try {
        final downloads = await ref.read(offlineDownloadServiceProvider).list();
        for (final record in downloads) {
          await ref.read(offlineDownloadServiceProvider).remove(record);
        }
      } catch (_) {}
      try {
        await WebViewCookieManager().clearCookies();
      } catch (_) {}
      if (!mounted) return;
      context.go('/home');
    } catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final matches = _confirm.text.trim() == 'DELETE';
    return Scaffold(
      appBar: AppBar(title: Text(l10n.deleteAccount)),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          InfoCard(
            color: AppColors.errorBg,
            child: Text(
              l10n.deleteAccountWarning,
              style: Theme.of(context).textTheme.bodyLarge?.copyWith(color: AppColors.error),
            ),
          ),
          const SizedBox(height: 16),
          TextField(
            controller: _confirm,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(labelText: l10n.typeDelete),
          ),
          const SizedBox(height: 16),
          FilledButton.icon(
            style: FilledButton.styleFrom(backgroundColor: AppColors.error),
            onPressed: !matches || _busy ? null : _delete,
            icon: _busy ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2)) : const Icon(Icons.delete_forever_rounded),
            label: Text(l10n.deleteAccount),
          ),
        ],
      ),
    );
  }
}
