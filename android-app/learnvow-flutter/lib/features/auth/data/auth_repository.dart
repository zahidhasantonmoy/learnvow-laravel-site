import 'dart:convert';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/device_id_service.dart';
import '../../../core/storage/key_value_store.dart';
import '../../../core/storage/secure_storage.dart';
import '../models/user_profile.dart';

class OtpRequestResult {
  const OtpRequestResult({this.cooldownSeconds = 60, this.phone, this.message});

  final int cooldownSeconds;
  final String? phone;
  final String? message;
}

class AuthRepository {
  AuthRepository(this._api, this._store, this._deviceService);

  final ApiClient _api;
  final KeyValueStore _store;
  final DeviceIdService _deviceService;

  Future<OtpRequestResult> requestOtp(String phone) async {
    try {
      final response = await _api.post('/auth/otp', data: {'phone': phone});
      final data = asMap(response.data);
      return OtpRequestResult(
        cooldownSeconds: (data['resend_available_in'] as num?)?.toInt() ?? 60,
        phone: data['phone']?.toString(),
        message: data['message']?.toString(),
      );
    } on ApiException catch (error) {
      if (error.statusCode == 429 && error.retryAfter != null) {
        rethrow;
      }
      rethrow;
    }
  }

  Future<UserProfile> verifyOtp({
    required String phone,
    required String code,
    String? name,
    String? referralCode,
  }) async {
    final device = await _deviceService.getIdentity();
    final response = await _api.post('/auth/otp/verify', data: {
      'phone': phone,
      'code': code,
      'device_id': device.deviceId,
      'device_name': device.deviceName,
      'platform': DeviceIdentity.platform,
      if (name != null && name.trim().isNotEmpty) 'name': name.trim(),
      if (referralCode != null && referralCode.trim().isNotEmpty) 'referral_code': referralCode.trim(),
    });
    return _consumeAuthResponse(asMap(response.data));
  }

  Future<UserProfile> loginWithEmail(String email, String password) async {
    final device = await _deviceService.getIdentity();
    final response = await _api.post('/auth/login', data: {
      'email': email,
      'password': password,
      'device_id': device.deviceId,
      'device_name': device.deviceName,
      'platform': DeviceIdentity.platform,
    });
    return _consumeAuthResponse(asMap(response.data));
  }

  Future<UserProfile> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? phone,
    String? referralCode,
  }) async {
    final device = await _deviceService.getIdentity();
    final response = await _api.post('/auth/register', data: {
      'name': name,
      'email': email,
      'password': password,
      'password_confirmation': passwordConfirmation,
      if (phone != null && phone.trim().isNotEmpty) 'phone': phone.trim(),
      'device_id': device.deviceId,
      'device_name': device.deviceName,
      'platform': DeviceIdentity.platform,
      if (referralCode != null && referralCode.trim().isNotEmpty) 'referral_code': referralCode.trim(),
    });
    return _consumeAuthResponse(asMap(response.data));
  }

  Future<UserProfile> _consumeAuthResponse(Map<String, dynamic> data) async {
    final token = data['token']?.toString();
    if (token == null || token.isEmpty) {
      throw ApiException(message: 'Authentication response did not include a token.');
    }
    await _store.write(StorageKeys.token, token);
    final userJson = asMap(data['user']);
    final user = UserProfile.fromJson(userJson);
    await _cacheUser(user);
    return user;
  }

  Future<UserProfile> me() async {
    final response = await _api.get('/me');
    final user = UserProfile.fromJson(asMap(response.data));
    await _cacheUser(user);
    return user;
  }

  Future<void> _cacheUser(UserProfile user) async {
    await _store.write(StorageKeys.cachedUser, jsonEncode(user.toJson()));
    if (user.premiumEndsAt != null) {
      await _store.write(StorageKeys.premiumEndsAt, user.premiumEndsAt!.toIso8601String());
    } else {
      await _store.delete(StorageKeys.premiumEndsAt);
    }
  }

  Future<UserProfile?> cachedUser() async {
    final raw = await _store.read(StorageKeys.cachedUser);
    if (raw == null || raw.isEmpty) return null;
    try {
      final map = jsonDecode(raw) as Map<String, dynamic>;
      return UserProfile.fromJson(map);
    } catch (_) {
      return null;
    }
  }

  Future<void> logout() async {
    try {
      await _api.post('/auth/logout');
    } on ApiException {
      // Local logout must always succeed.
    }
    await _store.delete(StorageKeys.token);
  }

  Future<void> forgotPassword(String email) async {
    await _api.post('/auth/forgot-password', data: {'email': email});
  }

  Future<void> resetPassword({
    required String email,
    required String token,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _api.post('/auth/reset-password', data: {
      'email': email,
      'token': token,
      'password': password,
      'password_confirmation': passwordConfirmation,
    });
  }

  Future<void> changePassword({
    required String currentPassword,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _api.put('/me/password', data: {
      'current_password': currentPassword,
      'password': password,
      'password_confirmation': passwordConfirmation,
    });
  }

  Future<void> verifyEmailCode(String code) async {
    await _api.post('/email/verify-code', data: {'code': code});
  }

  Future<void> resendEmailCode() async {
    await _api.post('/email/resend');
  }

  Future<OtpRequestResult> requestPhoneOtp(String phone) async {
    final response = await _api.post('/phone/otp', data: {'phone': phone});
    final data = asMap(response.data);
    return OtpRequestResult(
      cooldownSeconds: (data['resend_cooldown_seconds'] as num?)?.toInt() ?? 60,
      phone: data['phone']?.toString(),
      message: data['message']?.toString(),
    );
  }

  Future<void> verifyPhoneOtp(String phone, String code) async {
    await _api.post('/phone/verify', data: {'phone': phone, 'code': code});
  }

  Future<bool> deleteAccount() async {
    await _api.delete('/me', data: {'confirm_delete': 'DELETE'});
    await _store.clear();
    return true;
  }

  Future<void> registerFcmToken(String token) async {
    await _api.post('/me/devices/fcm-token', data: {'token': token});
  }
}
