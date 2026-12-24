import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../features/auth/data/auth_repository.dart';

final pushServiceProvider = Provider<PushService>((ref) => PushService());

class PushService {
  PushService();

  final FlutterLocalNotificationsPlugin _local = FlutterLocalNotificationsPlugin();
  StreamSubscription<String>? _tokenSubscription;
  bool _ready = false;
  void Function(String route)? onNavigate;
  AuthRepository? _authRepository;

  Future<void> initialize() async {
    if (_ready) return;
    try {
      await Firebase.initializeApp();
      const android = AndroidInitializationSettings('@mipmap/ic_launcher');
      const settings = InitializationSettings(android: android);
      await _local.initialize(
        settings,
        onDidReceiveNotificationResponse: (response) async {
          final route = routeFromUrl(response.payload);
          if (route != null) onNavigate?.call(route);
        },
      );
      await FirebaseMessaging.instance.requestPermission();
      FirebaseMessaging.onMessage.listen(_showForeground);
      FirebaseMessaging.onMessageOpenedApp.listen((message) {
        final route = routeFromUrl(message.data['action_url']?.toString() ?? message.data['route']?.toString());
        if (route != null) onNavigate?.call(route);
      });
      final initial = await FirebaseMessaging.instance.getInitialMessage();
      if (initial != null) {
        final route = routeFromUrl(initial.data['action_url']?.toString() ?? initial.data['route']?.toString());
        if (route != null) {
          Future<void>.delayed(const Duration(milliseconds: 800), () => onNavigate?.call(route));
        }
      }
      _ready = true;
    } catch (error) {
      debugPrint('Push disabled: $error');
      _ready = false;
    }
  }

  Future<void> _showForeground(RemoteMessage message) async {
    final notification = message.notification;
    if (notification == null) return;
    const details = NotificationDetails(
      android: AndroidNotificationDetails(
        'learnvow_updates',
        'LearnVow updates',
        channelDescription: 'Payment, subscription and new book updates',
        importance: Importance.high,
        priority: Priority.high,
      ),
    );
    try {
      await _local.show(
        notification.hashCode,
        notification.title,
        notification.body,
        details,
        payload: message.data['action_url']?.toString(),
      );
    } catch (_) {}
  }

  Future<void> startForUser(AuthRepository repository) async {
    _authRepository = repository;
    if (!_ready) return;
    try {
      // ignore: deprecated_member_use
      final token = await FirebaseMessaging.instance.getToken();
      if (token != null && token.isNotEmpty) {
        await repository.registerFcmToken(token);
      }
      await _tokenSubscription?.cancel();
      // ignore: deprecated_member_use
      _tokenSubscription = FirebaseMessaging.instance.onTokenRefresh.listen((next) async {
        try {
          await _authRepository?.registerFcmToken(next);
        } catch (_) {}
      });
    } catch (error) {
      debugPrint('FCM token registration skipped: $error');
    }
  }

  Future<void> stop() async {
    await _tokenSubscription?.cancel();
    _tokenSubscription = null;
    try {
      // ignore: deprecated_member_use
      await FirebaseMessaging.instance.deleteToken();
    } catch (_) {}
  }
}

String? routeFromUrl(String? raw) {
  if (raw == null || raw.trim().isEmpty) return null;
  final value = raw.trim();
  if (value.startsWith('/')) {
    final uri = Uri.tryParse(value);
    if (uri == null) return null;
    return _normalizePath(uri.path, query: uri.query);
  }
  final uri = Uri.tryParse(value);
  if (uri == null) return null;
  return _normalizePath(uri.path, query: uri.query);
}

String? _normalizePath(String path, {String? query}) {
  var normalized = path.replaceFirst(RegExp(r'^/bn(?=/|$)'), '');
  if (normalized.isEmpty) normalized = '/';
  final bookMatch = RegExp(r'^/books/([^/]+)$').firstMatch(normalized);
  if (bookMatch != null) return '/books/${bookMatch.group(1)}';
  switch (normalized) {
    case '/my-library':
    case '/library':
      return '/library';
    case '/subscription':
    case '/premium':
      return '/subscription';
    case '/referrals':
      return '/referrals';
    case '/support':
    case '/support-chat':
    case '/support-tickets':
      return '/support';
    case '/account/profile':
      return '/profile';
    case '/gifts/redeem':
      return query != null && query.isNotEmpty ? '/gifts/redeem?$query' : '/gifts/redeem';
    case '/notifications':
      return '/notifications';
    case '/wallet':
      return '/wallet';
    case '/orders':
      return '/orders';
  }
  if (normalized.startsWith('/clubs/')) return normalized;
  if (normalized.startsWith('/reset-password/')) return normalized;
  if (normalized.startsWith('/books/')) return normalized;
  return null;
}
