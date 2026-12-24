import 'package:audio_service/audio_service.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'app.dart';
import 'core/l10n/bn_numeral.dart';
import 'core/network/api_client.dart';
import 'core/storage/app_settings.dart';
import 'core/storage/local_database.dart';
import 'core/storage/secure_storage.dart';
import 'features/audiobook/data/audio_handler.dart';
import 'features/reader/data/reader_repository.dart';

Future<LearnVowAudioHandler> _initAudioHandler() async {
  try {
    return await AudioService.init<LearnVowAudioHandler>(
      builder: LearnVowAudioHandler.new,
      config: const AudioServiceConfig(
        androidNotificationChannelId: 'com.learnvow.app.audio',
        androidNotificationChannelName: 'Audiobook playback',
        androidNotificationOngoing: true,
        androidStopForegroundOnPause: true,
      ),
    );
  } catch (_) {
    return LearnVowAudioHandler();
  }
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final store = SecureKeyValueStore();
  final settings = await AppSettings.load(store);
  NumeralPreference.bengali = settings.bengaliNumerals;
  final database = await LocalDatabase.open();
  final audioHandler = await _initAudioHandler();

  final container = ProviderContainer(
    overrides: [
      keyValueStoreProvider.overrideWithValue(store),
      initialSettingsProvider.overrideWithValue(settings),
      localDatabaseProvider.overrideWithValue(database),
      audioHandlerProvider.overrideWithValue(audioHandler),
    ],
  );

  audioHandler.configure(
    repository: container.read(readerRepositoryProvider),
    deviceService: container.read(deviceIdServiceProvider),
    store: store,
  );

  runApp(
    UncontrolledProviderScope(
      container: container,
      child: const LearnVowApp(),
    ),
  );
}
