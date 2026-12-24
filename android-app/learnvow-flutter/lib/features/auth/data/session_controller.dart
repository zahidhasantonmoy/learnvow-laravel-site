import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/storage/key_value_store.dart';
import '../../../core/storage/secure_storage.dart';
import '../models/user_profile.dart';
import 'auth_repository.dart';

final authRepositoryProvider = Provider<AuthRepository>((ref) {
  return AuthRepository(
    ref.watch(apiClientProvider),
    ref.watch(keyValueStoreProvider),
    ref.watch(deviceIdServiceProvider),
  );
});

final sessionProvider = AsyncNotifierProvider<SessionController, UserProfile?>(
  SessionController.new,
);

final currentUserProvider = Provider<UserProfile?>(
  (ref) => ref.watch(sessionProvider).value,
);

final isLoggedInProvider = Provider<bool>(
  (ref) => ref.watch(currentUserProvider) != null,
);

final isPremiumProvider = Provider<bool>(
  (ref) => ref.watch(currentUserProvider)?.isPremium ?? false,
);

class SessionController extends AsyncNotifier<UserProfile?> {
  late ApiClient _api;
  late KeyValueStore _store;
  late AuthRepository _repository;

  @override
  Future<UserProfile?> build() async {
    _api = ref.watch(apiClientProvider);
    _store = ref.watch(keyValueStoreProvider);
    _repository = ref.watch(authRepositoryProvider);
    _api.onUnauthorized = _handleUnauthorized;

    final token = await _store.read(StorageKeys.token);
    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      return await _repository.me();
    } on ApiException catch (error) {
      if (error.isUnauthorized) {
        await _store.delete(StorageKeys.token);
        return null;
      }
      return _repository.cachedUser();
    } catch (_) {
      return _repository.cachedUser();
    }
  }

  void _handleUnauthorized() {
    _store.delete(StorageKeys.token);
    _store.delete(StorageKeys.cachedUser);
    Future<void>.microtask(() {
      if (ref.mounted) {
        state = const AsyncData(null);
      }
    });
  }

  Future<void> refresh() async {
    try {
      final user = await _repository.me();
      state = AsyncData(user);
    } on ApiException catch (error) {
      if (error.isUnauthorized) {
        await _store.delete(StorageKeys.token);
        state = const AsyncData(null);
      } else {
        final cached = await _repository.cachedUser();
        if (state.value == null && cached != null) {
          state = AsyncData(cached);
        }
        rethrow;
      }
    }
  }

  Future<OtpRequestResult> requestOtp(String phone) => _repository.requestOtp(phone);

  Future<UserProfile> verifyOtp({
    required String phone,
    required String code,
    String? name,
    String? referralCode,
  }) async {
    final user = await _repository.verifyOtp(
      phone: phone,
      code: code,
      name: name,
      referralCode: referralCode,
    );
    state = AsyncData(user);
    return user;
  }

  Future<UserProfile> loginWithEmail(String email, String password) async {
    final user = await _repository.loginWithEmail(email, password);
    state = AsyncData(user);
    return user;
  }

  Future<UserProfile> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? phone,
    String? referralCode,
  }) async {
    final user = await _repository.register(
      name: name,
      email: email,
      password: password,
      passwordConfirmation: passwordConfirmation,
      phone: phone,
      referralCode: referralCode,
    );
    state = AsyncData(user);
    return user;
  }

  Future<void> logout() async {
    await _repository.logout();
    await _store.delete(StorageKeys.token);
    await _store.delete(StorageKeys.cachedUser);
    await _store.delete(StorageKeys.premiumEndsAt);
    state = const AsyncData(null);
  }

  Future<void> deleteAccount() async {
    await _repository.deleteAccount();
    state = const AsyncData(null);
  }

  Future<void> updateCachedUser(UserProfile user) async {
    state = AsyncData(user);
  }
}
