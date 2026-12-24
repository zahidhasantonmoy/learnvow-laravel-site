import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../data/session_controller.dart';

String _validRedirect(String? value) {
  if (value == null) return '/home';
  if (!value.startsWith('/') || value.startsWith('//')) return '/home';
  if (value.startsWith('/login') || value.startsWith('/register')) return '/home';
  return value;
}

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key, this.redirect});

  final String? redirect;

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> with SingleTickerProviderStateMixin {
  late final TabController _tabs = TabController(length: 2, vsync: this);
  final _phone = TextEditingController();
  final _code = TextEditingController();
  final _name = TextEditingController();
  final _referral = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _loading = false;
  bool _otpSent = false;
  int _cooldown = 0;
  Timer? _timer;
  String? _error;

  @override
  void dispose() {
    _timer?.cancel();
    _tabs.dispose();
    _phone.dispose();
    _code.dispose();
    _name.dispose();
    _referral.dispose();
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  void _startCooldown(int seconds) {
    _timer?.cancel();
    setState(() => _cooldown = seconds.clamp(0, 600));
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) return;
      if (_cooldown <= 1) {
        timer.cancel();
        setState(() => _cooldown = 0);
      } else {
        setState(() => _cooldown -= 1);
      }
    });
  }

  Future<void> _sendOtp() async {
    final phone = _phone.text.trim();
    if (phone.isEmpty) {
      setState(() => _error = context.l10n.enterValidValue);
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await ref.read(sessionProvider.notifier).requestOtp(phone);
      if (!mounted) return;
      setState(() => _otpSent = true);
      _startCooldown(result.cooldownSeconds);
      showAppSnack(context, result.message ?? (context.isBengali ? 'OTP পাঠানো হয়েছে' : 'OTP sent'));
    } on ApiException catch (error) {
      if (!mounted) return;
      if (error.statusCode == 429) {
        _startCooldown(error.retryAfter ?? 60);
        setState(() => _otpSent = true);
      }
      setState(() => _error = friendlyError(context, error));
    } catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _verifyOtp() async {
    if (_code.text.trim().length != 6) {
      setState(() => _error = context.l10n.otp);
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref.read(sessionProvider.notifier).verifyOtp(
            phone: _phone.text.trim(),
            code: _code.text.trim(),
            name: _name.text.trim().isEmpty ? null : _name.text.trim(),
            referralCode: _referral.text.trim().isEmpty ? null : _referral.text.trim(),
          );
      if (!mounted) return;
      context.go(_validRedirect(widget.redirect));
    } on ApiException catch (error) {
      if (!mounted) return;
      setState(() => _error = friendlyError(context, error));
    } catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loginEmail() async {
    if (_email.text.trim().isEmpty || _password.text.isEmpty) {
      setState(() => _error = context.l10n.enterValidValue);
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref
          .read(sessionProvider.notifier)
          .loginWithEmail(_email.text.trim(), _password.text);
      if (!mounted) return;
      context.go(_validRedirect(widget.redirect));
    } on ApiException catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.login),
        actions: [
          TextButton(
            onPressed: () => context.go('/home'),
            child: Text(context.isBengali ? 'অতিথি হিসেবে' : 'Guest'),
          ),
        ],
      ),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const AppLogo(compact: true),
              const SizedBox(height: 20),
              TabBar(
                controller: _tabs,
                onTap: (_) => setState(() => _error = null),
                tabs: [
                  Tab(text: context.isBengali ? 'ফোন OTP' : 'Phone OTP'),
                  Tab(text: l10n.email),
                ],
              ),
              const SizedBox(height: 18),
              if (_error != null) ...[
                InfoCard(
                  color: AppColors.errorBg,
                  padding: const EdgeInsets.all(12),
                  child: Text(_error!, style: TextStyle(color: AppColors.error, fontFamily: Theme.of(context).textTheme.bodyMedium?.fontFamily)),
                ),
                const SizedBox(height: 12),
              ],
              SizedBox(
                height: 372,
                child: TabBarView(
                  controller: _tabs,
                  children: [
                    SingleChildScrollView(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          TextField(
                            controller: _phone,
                            keyboardType: TextInputType.phone,
                            decoration: InputDecoration(labelText: l10n.phone, hintText: '01XXXXXXXXX'),
                          ),
                          const SizedBox(height: 12),
                          if (!_otpSent)
                            LoadingButton(
                              label: l10n.sendOtp,
                              loading: _loading,
                              onPressed: _sendOtp,
                              icon: Icons.sms_outlined,
                            )
                          else ...[
                            TextField(
                              controller: _code,
                              keyboardType: TextInputType.number,
                              maxLength: 6,
                              decoration: InputDecoration(labelText: l10n.otp, counterText: ''),
                            ),
                            const SizedBox(height: 10),
                            TextField(
                              controller: _name,
                              textCapitalization: TextCapitalization.words,
                              decoration: InputDecoration(
                                labelText: context.isBengali ? 'নাম (নতুন হলে)' : 'Name (new users)',
                              ),
                            ),
                            const SizedBox(height: 10),
                            TextField(
                              controller: _referral,
                              decoration: InputDecoration(
                                labelText: context.isBengali ? 'রেফারেল কোড (ঐচ্ছিক)' : 'Referral code (optional)',
                              ),
                            ),
                            const SizedBox(height: 14),
                            LoadingButton(label: l10n.verify, loading: _loading, onPressed: _verifyOtp, icon: Icons.verified_user_outlined),
                            const SizedBox(height: 8),
                            TextButton(
                              onPressed: _cooldown > 0 || _loading ? null : _sendOtp,
                              child: Text(
                                _cooldown > 0
                                    ? l10n.resendIn(_cooldown)
                                    : (context.isBengali ? 'কোড আবার পাঠান' : 'Resend code'),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    SingleChildScrollView(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          TextField(
                            controller: _email,
                            keyboardType: TextInputType.emailAddress,
                            decoration: InputDecoration(labelText: l10n.email),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: _password,
                            obscureText: true,
                            decoration: InputDecoration(labelText: l10n.password),
                            onSubmitted: (_) => _loginEmail(),
                          ),
                          Align(
                            alignment: Alignment.centerRight,
                            child: TextButton(
                              onPressed: () => context.push('/forgot-password'),
                              child: Text(l10n.forgotPassword),
                            ),
                          ),
                          LoadingButton(label: l10n.login, loading: _loading, onPressed: _loginEmail, icon: Icons.login_rounded),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              OutlinedButton(
                onPressed: () => context.push('/register'),
                child: Text(l10n.register),
              ),
              const SizedBox(height: 10),
              TextButton(
                onPressed: () => context.push('/gifts/redeem'),
                child: Text(context.isBengali ? 'উপহার কোড রিডিম করুন' : 'Redeem a gift code'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class RegisterScreen extends ConsumerStatefulWidget {
  const RegisterScreen({super.key});

  @override
  ConsumerState<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends ConsumerState<RegisterScreen> {
  final _name = TextEditingController();
  final _email = TextEditingController();
  final _phone = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  final _referral = TextEditingController();
  bool _loading = false;
  String? _error;

  @override
  void dispose() {
    _name.dispose();
    _email.dispose();
    _phone.dispose();
    _password.dispose();
    _confirm.dispose();
    _referral.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_name.text.trim().isEmpty || _email.text.trim().isEmpty || _password.text.length < 8) {
      setState(() => _error = context.l10n.enterValidValue);
      return;
    }
    if (_password.text != _confirm.text) {
      setState(() => _error = context.isBengali ? 'পাসওয়ার্ড মিলছে না' : 'Passwords do not match');
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref.read(sessionProvider.notifier).register(
            name: _name.text.trim(),
            email: _email.text.trim(),
            password: _password.text,
            passwordConfirmation: _confirm.text,
            phone: _phone.text.trim().isEmpty ? null : _phone.text.trim(),
            referralCode: _referral.text.trim().isEmpty ? null : _referral.text.trim(),
          );
      if (!mounted) return;
      context.go('/home');
    } on ApiException catch (error) {
      if (!mounted) return;
      final fieldError = error.firstError('email') ?? error.firstError('password') ?? error.firstError('phone');
      setState(() => _error = fieldError ?? friendlyError(context, error));
    } catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.register)),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_error != null) ...[
                InfoCard(
                  color: AppColors.errorBg,
                  padding: const EdgeInsets.all(12),
                  child: Text(_error!, style: const TextStyle(color: AppColors.error)),
                ),
                const SizedBox(height: 12),
              ],
              TextField(controller: _name, decoration: InputDecoration(labelText: l10n.name)),
              const SizedBox(height: 12),
              TextField(controller: _email, keyboardType: TextInputType.emailAddress, decoration: InputDecoration(labelText: l10n.email)),
              const SizedBox(height: 12),
              TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: '${l10n.phone} (${context.isBengali ? 'ঐচ্ছিক' : 'optional'})')),
              const SizedBox(height: 12),
              TextField(controller: _password, obscureText: true, decoration: InputDecoration(labelText: l10n.password)),
              const SizedBox(height: 12),
              TextField(controller: _confirm, obscureText: true, decoration: InputDecoration(labelText: l10n.confirmPassword)),
              const SizedBox(height: 12),
              TextField(controller: _referral, decoration: InputDecoration(labelText: context.isBengali ? 'রেফারেল কোড (ঐচ্ছিক)' : 'Referral code (optional)')),
              const SizedBox(height: 18),
              LoadingButton(label: l10n.register, loading: _loading, onPressed: _submit, icon: Icons.person_add_alt_1_rounded),
            ],
          ),
        ),
      ),
    );
  }
}

class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  ConsumerState<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  final _email = TextEditingController();
  bool _loading = false;
  bool _sent = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_email.text.trim().isEmpty) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref.read(authRepositoryProvider).forgotPassword(_email.text.trim());
      if (mounted) setState(() => _sent = true);
    } on ApiException catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.forgotPassword)),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_sent)
                InfoCard(
                  child: Text(
                    context.isBengali
                        ? 'আপনার ইমেইলে রিসেট লিংক পাঠানো হয়েছে (যদি অ্যাকাউন্ট থাকে)। লিংকটি খুলে নতুন পাসওয়ার্ড দিন।'
                        : 'If an account exists, a reset link has been sent to your email. Open the link to set a new password.',
                  ),
                )
              else ...[
                TextField(controller: _email, keyboardType: TextInputType.emailAddress, decoration: InputDecoration(labelText: l10n.email)),
                if (_error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(_error!, style: const TextStyle(color: AppColors.error))),
                const SizedBox(height: 16),
                LoadingButton(label: context.isBengali ? 'রিসেট লিংক পাঠান' : 'Send reset link', loading: _loading, onPressed: _submit, icon: Icons.email_outlined),
              ],
              const SizedBox(height: 12),
              TextButton(
                onPressed: () => context.push('/reset-password/manual'),
                child: Text(context.isBengali ? 'রিসেট টোকেন আছে?' : 'Have a reset token?'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class ResetPasswordScreen extends ConsumerStatefulWidget {
  const ResetPasswordScreen({super.key, required this.token, this.email});

  final String token;
  final String? email;

  @override
  ConsumerState<ResetPasswordScreen> createState() => _ResetPasswordScreenState();
}

class _ResetPasswordScreenState extends ConsumerState<ResetPasswordScreen> {
  late final TextEditingController _email = TextEditingController(text: widget.email ?? '');
  late final TextEditingController _token = TextEditingController(text: widget.token == 'manual' ? '' : widget.token);
  final _password = TextEditingController();
  final _confirm = TextEditingController();
  bool _loading = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _token.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_email.text.trim().isEmpty || _token.text.trim().isEmpty || _password.text.length < 8) {
      setState(() => _error = context.l10n.enterValidValue);
      return;
    }
    if (_password.text != _confirm.text) {
      setState(() => _error = context.isBengali ? 'পাসওয়ার্ড মিলছে না' : 'Passwords do not match');
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref.read(authRepositoryProvider).resetPassword(
            email: _email.text.trim(),
            token: _token.text.trim(),
            password: _password.text,
            passwordConfirmation: _confirm.text,
          );
      if (!mounted) return;
      showAppSnack(context, context.l10n.success);
      context.go('/login');
    } on ApiException catch (error) {
      if (mounted) setState(() => _error = error.firstError('email') ?? friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.resetPassword)),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextField(controller: _email, keyboardType: TextInputType.emailAddress, decoration: InputDecoration(labelText: l10n.email)),
              const SizedBox(height: 12),
              TextField(controller: _token, decoration: InputDecoration(labelText: context.isBengali ? 'রিসেট টোকেন' : 'Reset token')),
              const SizedBox(height: 12),
              TextField(controller: _password, obscureText: true, decoration: InputDecoration(labelText: l10n.newPassword)),
              const SizedBox(height: 12),
              TextField(controller: _confirm, obscureText: true, decoration: InputDecoration(labelText: l10n.confirmPassword)),
              if (_error != null) Padding(padding: const EdgeInsets.only(top: 10), child: Text(_error!, style: const TextStyle(color: AppColors.error))),
              const SizedBox(height: 16),
              LoadingButton(label: l10n.resetPassword, loading: _loading, onPressed: _submit, icon: Icons.lock_reset_rounded),
            ],
          ),
        ),
      ),
    );
  }
}

class VerifyEmailScreen extends ConsumerStatefulWidget {
  const VerifyEmailScreen({super.key});

  @override
  ConsumerState<VerifyEmailScreen> createState() => _VerifyEmailScreenState();
}

class _VerifyEmailScreenState extends ConsumerState<VerifyEmailScreen> {
  final _code = TextEditingController();
  bool _loading = false;
  String? _error;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _verify() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref.read(authRepositoryProvider).verifyEmailCode(_code.text.trim());
      await ref.read(sessionProvider.notifier).refresh();
      if (!mounted) return;
      showAppSnack(context, context.l10n.success);
      if (context.canPop()) {
        context.pop();
      } else {
        context.go('/account');
      }
    } on ApiException catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _resend() async {
    try {
      await ref.read(authRepositoryProvider).resendEmailCode();
      if (mounted) showAppSnack(context, context.isBengali ? 'কোড পাঠানো হয়েছে' : 'Code sent');
    } on ApiException catch (error) {
      if (mounted) showAppSnack(context, friendlyError(context, error), error: true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final user = ref.watch(currentUserProvider);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.verifyEmail)),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(l10n.verifyEmailPrompt, style: Theme.of(context).textTheme.bodyLarge),
              if (user?.email != null) Padding(padding: const EdgeInsets.only(top: 6), child: Text(user!.email!, style: Theme.of(context).textTheme.titleMedium)),
              const SizedBox(height: 18),
              TextField(controller: _code, keyboardType: TextInputType.number, maxLength: 6, decoration: InputDecoration(labelText: l10n.verificationCode, counterText: '')),
              if (_error != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(_error!, style: const TextStyle(color: AppColors.error))),
              const SizedBox(height: 14),
              LoadingButton(label: l10n.verify, loading: _loading, onPressed: _verify, icon: Icons.mark_email_read_outlined),
              TextButton(onPressed: _resend, child: Text(l10n.resendCode)),
            ],
          ),
        ),
      ),
    );
  }
}

class VerifyPhoneScreen extends ConsumerStatefulWidget {
  const VerifyPhoneScreen({super.key});

  @override
  ConsumerState<VerifyPhoneScreen> createState() => _VerifyPhoneScreenState();
}

class _VerifyPhoneScreenState extends ConsumerState<VerifyPhoneScreen> {
  late final TextEditingController _phone;
  final _code = TextEditingController();
  bool _loading = false;
  bool _sent = false;
  int _cooldown = 0;
  Timer? _timer;
  String? _error;

  @override
  void initState() {
    super.initState();
    _phone = TextEditingController(text: ref.read(currentUserProvider)?.phone ?? '');
  }

  @override
  void dispose() {
    _timer?.cancel();
    _phone.dispose();
    _code.dispose();
    super.dispose();
  }

  void _startCooldown(int seconds) {
    _timer?.cancel();
    setState(() => _cooldown = seconds.clamp(0, 600));
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) return;
      if (_cooldown <= 1) {
        timer.cancel();
        setState(() => _cooldown = 0);
      } else {
        setState(() => _cooldown -= 1);
      }
    });
  }

  Future<void> _send() async {
    if (_phone.text.trim().isEmpty) return;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await ref.read(authRepositoryProvider).requestPhoneOtp(_phone.text.trim());
      if (!mounted) return;
      setState(() => _sent = true);
      _startCooldown(result.cooldownSeconds);
    } on ApiException catch (error) {
      if (!mounted) return;
      if (error.statusCode == 429) {
        _startCooldown(error.retryAfter ?? 60);
        setState(() => _sent = true);
      }
      setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _verify() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      await ref.read(authRepositoryProvider).verifyPhoneOtp(_phone.text.trim(), _code.text.trim());
      await ref.read(sessionProvider.notifier).refresh();
      if (!mounted) return;
      showAppSnack(context, context.l10n.success);
      if (context.canPop()) {
        context.pop();
      } else {
        context.go('/account');
      }
    } on ApiException catch (error) {
      if (mounted) setState(() => _error = friendlyError(context, error));
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.verifyPhone)),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(l10n.verifyPhonePrompt, style: Theme.of(context).textTheme.bodyLarge),
              const SizedBox(height: 18),
              TextField(controller: _phone, keyboardType: TextInputType.phone, decoration: InputDecoration(labelText: l10n.phone)),
              const SizedBox(height: 12),
              if (!_sent)
                LoadingButton(label: l10n.sendOtp, loading: _loading, onPressed: _send, icon: Icons.sms_outlined)
              else ...[
                TextField(controller: _code, keyboardType: TextInputType.number, maxLength: 6, decoration: InputDecoration(labelText: l10n.otp, counterText: '')),
                if (_error != null) Padding(padding: const EdgeInsets.only(top: 8), child: Text(_error!, style: const TextStyle(color: AppColors.error))),
                const SizedBox(height: 12),
                LoadingButton(label: l10n.verify, loading: _loading, onPressed: _verify, icon: Icons.verified_user_outlined),
                TextButton(
                  onPressed: _cooldown > 0 || _loading ? null : _send,
                  child: Text(_cooldown > 0 ? l10n.resendIn(_cooldown) : l10n.resendCode),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}
