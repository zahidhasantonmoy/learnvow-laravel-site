import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../l10n/bn_numeral.dart';
import '../storage/key_value_store.dart';
import '../storage/secure_storage.dart';

enum AppThemePref { system, light, dark }

class AppSettings {
  const AppSettings({
    this.locale = 'en',
    this.theme = AppThemePref.system,
    this.bengaliNumerals = true,
    this.onboarded = false,
  });

  final String locale;
  final AppThemePref theme;
  final bool bengaliNumerals;
  final bool onboarded;

  ThemeMode get themeMode => switch (theme) {
        AppThemePref.system => ThemeMode.system,
        AppThemePref.light => ThemeMode.light,
        AppThemePref.dark => ThemeMode.dark,
      };

  AppSettings copyWith({
    String? locale,
    AppThemePref? theme,
    bool? bengaliNumerals,
    bool? onboarded,
  }) =>
      AppSettings(
        locale: locale ?? this.locale,
        theme: theme ?? this.theme,
        bengaliNumerals: bengaliNumerals ?? this.bengaliNumerals,
        onboarded: onboarded ?? this.onboarded,
      );

  static Future<AppSettings> load(KeyValueStore store) async {
    final locale = await store.read(StorageKeys.locale) ?? 'en';
    final themeName = await store.read(StorageKeys.themeMode);
    final numerals = await store.read(StorageKeys.bengaliNumerals);
    final onboarded = await store.read(StorageKeys.onboarded);
    return AppSettings(
      locale: locale == 'bn' ? 'bn' : 'en',
      theme: AppThemePref.values.firstWhere(
        (value) => value.name == themeName,
        orElse: () => AppThemePref.system,
      ),
      bengaliNumerals: numerals != 'false',
      onboarded: onboarded == 'true',
    );
  }
}

final keyValueStoreProvider = Provider<KeyValueStore>(
  (ref) => throw UnimplementedError('keyValueStoreProvider must be overridden'),
);

final initialSettingsProvider = Provider<AppSettings>(
  (ref) => const AppSettings(),
);

final settingsProvider = NotifierProvider<SettingsController, AppSettings>(
  SettingsController.new,
);

class SettingsController extends Notifier<AppSettings> {
  @override
  AppSettings build() {
    final settings = ref.watch(initialSettingsProvider);
    NumeralPreference.bengali = settings.bengaliNumerals;
    return settings;
  }

  KeyValueStore get _store => ref.read(keyValueStoreProvider);

  Future<void> completeOnboarding(String locale) async {
    state = state.copyWith(locale: locale, onboarded: true);
    await _store.write(StorageKeys.locale, locale);
    await _store.write(StorageKeys.onboarded, 'true');
  }

  Future<void> setLocale(String locale) async {
    final normalized = locale == 'bn' ? 'bn' : 'en';
    state = state.copyWith(locale: normalized);
    await _store.write(StorageKeys.locale, normalized);
  }

  Future<void> setTheme(AppThemePref theme) async {
    state = state.copyWith(theme: theme);
    await _store.write(StorageKeys.themeMode, theme.name);
  }

  Future<void> setBengaliNumerals(bool enabled) async {
    NumeralPreference.bengali = enabled;
    state = state.copyWith(bengaliNumerals: enabled);
    await _store.write(StorageKeys.bengaliNumerals, enabled.toString());
  }
}

String appLocaleCode(AppSettings settings) => settings.locale;
