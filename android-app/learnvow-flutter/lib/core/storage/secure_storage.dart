import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'key_value_store.dart';

class SecureKeyValueStore implements KeyValueStore {
  SecureKeyValueStore([FlutterSecureStorage? storage])
      : _storage = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _storage;

  @override
  Future<String?> read(String key) => _storage.read(key: key);

  @override
  Future<void> write(String key, String value) =>
      _storage.write(key: key, value: value);

  @override
  Future<void> delete(String key) => _storage.delete(key: key);

  @override
  Future<void> clear() => _storage.deleteAll();
}

class StorageKeys {
  static const token = 'auth_token';
  static const deviceId = 'device_id';
  static const deviceName = 'device_name';
  static const onboarded = 'onboarded';
  static const locale = 'locale';
  static const themeMode = 'theme_mode';
  static const bengaliNumerals = 'bengali_numerals';
  static const cachedUser = 'cached_user';
  static const premiumEndsAt = 'premium_ends_at';
}
