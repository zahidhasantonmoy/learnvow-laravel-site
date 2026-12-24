import 'dart:async';

import 'package:audio_service/audio_service.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:just_audio/just_audio.dart';

import '../../../core/storage/device_id_service.dart';
import '../../../core/storage/key_value_store.dart';
import '../../../core/storage/secure_storage.dart';
import '../../reader/data/reader_repository.dart';
import '../../reader/models/reader_models.dart';

final audioHandlerProvider = Provider<LearnVowAudioHandler>(
  (ref) => throw UnimplementedError('audioHandlerProvider must be overridden'),
);

final audioServiceInitializerProvider = Provider<Future<LearnVowAudioHandler> Function()>((ref) {
  return () async {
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
  };
});

class LearnVowAudioHandler extends BaseAudioHandler with SeekHandler {
  LearnVowAudioHandler();

  final AudioPlayer player = AudioPlayer();
  final ValueNotifier<AudiobookData?> audiobook = ValueNotifier(null);
  final ValueNotifier<AudioChapter?> currentChapter = ValueNotifier(null);
  final ValueNotifier<bool> busy = ValueNotifier(false);
  final ValueNotifier<String?> error = ValueNotifier(null);
  final ValueNotifier<Duration?> sleepRemaining = ValueNotifier(null);

  ReaderRepository? _repository;
  DeviceIdService? _deviceService;
  KeyValueStore? _store;
  Timer? _syncTimer;
  Timer? _sleepTimer;
  Timer? _sleepCountdown;
  String? _bookSlug;
  int _listenedSeconds = 0;
  bool _refreshingUrl = false;
  bool _handlingCompletion = false;
  StreamSubscription<PlayerState>? _stateSubscription;

  bool get isLoaded => audiobook.value != null && currentChapter.value != null;

  void configure({
    required ReaderRepository repository,
    required DeviceIdService deviceService,
    required KeyValueStore store,
  }) {
    _repository = repository;
    _deviceService = deviceService;
    _store = store;
    _stateSubscription ??= player.playerStateStream.listen((state) {
      _broadcastState();
      if (state.processingState == ProcessingState.completed) {
        _onCompleted();
      }
    });
    _syncTimer ??= Timer.periodic(const Duration(seconds: 30), (_) {
      if (player.playing) {
        _listenedSeconds += 30;
        unawaited(_syncProgress());
      }
    });
  }

  Future<Map<String, String>> _headers() async {
    final device = await _deviceService?.getIdentity();
    final token = await _store?.read(StorageKeys.token);
    return {
      if (device != null) 'X-Device-Id': device.deviceId,
      if (device != null) 'X-Device-Name': device.deviceName,
      'X-Device-Platform': DeviceIdentity.platform,
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  Future<void> load(
    AudiobookData data, {
    int? startChapterId,
    Duration initialPosition = Duration.zero,
    double speed = 1,
    bool autoPlay = false,
  }) async {
    await player.stop();
    audiobook.value = data;
    _bookSlug = data.bookSlug;
    _listenedSeconds = 0;
    error.value = null;
    queue.add(
      data.chapters
          .where((chapter) => chapter.hasAudio)
          .map(
            (chapter) => MediaItem(
              id: '${data.bookSlug}:${chapter.id}',
              album: data.bookSlug,
              title: chapter.title,
              duration: chapter.durationSeconds == null
                  ? null
                  : Duration(seconds: chapter.durationSeconds!),
            ),
          )
          .toList(),
    );
    await player.setSpeed(speed.clamp(0.75, 2.0));
    final playable = data.chapters.where((chapter) => chapter.hasAudio).toList();
    if (playable.isEmpty) {
      currentChapter.value = null;
      error.value = 'no_chapters';
      return;
    }
    var index = playable.indexWhere((chapter) => chapter.id == startChapterId);
    if (index < 0) index = 0;
    await _setChapter(index, initialPosition: initialPosition);
    if (autoPlay) {
      await play();
    }
  }

  List<AudioChapter> get _playableChapters =>
      (audiobook.value?.chapters ?? const <AudioChapter>[])
          .where((chapter) => chapter.hasAudio)
          .toList();

  Future<void> _setChapter(int index, {Duration initialPosition = Duration.zero, bool retry = true}) async {
    final chapters = _playableChapters;
    if (index < 0 || index >= chapters.length) return;
    final chapter = chapters[index];
    if (!chapter.unlocked || chapter.signedUrl == null) {
      error.value = 'chapter_locked';
      return;
    }
    busy.value = true;
    error.value = null;
    try {
      currentChapter.value = chapter;
      mediaItem.add(
        MediaItem(
          id: '${_bookSlug ?? ''}:${chapter.id}',
          album: _bookSlug,
          title: chapter.title,
          duration: chapter.durationSeconds == null
              ? null
              : Duration(seconds: chapter.durationSeconds!),
        ),
      );
      await player.setAudioSource(
        AudioSource.uri(Uri.parse(chapter.signedUrl!), headers: await _headers()),
        initialPosition: initialPosition,
      );
      _broadcastState();
      unawaited(_syncProgress());
    } catch (_) {
      if (retry && !_refreshingUrl) {
        _refreshingUrl = true;
        try {
          final refreshed = await _refreshSignedUrls();
          if (refreshed) {
            _refreshingUrl = false;
            await _setChapter(index, initialPosition: initialPosition, retry: false);
            return;
          }
        } finally {
          _refreshingUrl = false;
        }
      }
      error.value = 'audio_unavailable';
    } finally {
      busy.value = false;
    }
  }

  Future<bool> _refreshSignedUrls() async {
    final repository = _repository;
    final slug = _bookSlug;
    if (repository == null || slug == null) return false;
    try {
      final refreshed = await repository.audiobookChapters(slug);
      audiobook.value = refreshed;
      return true;
    } catch (_) {
      return false;
    }
  }

  Future<void> _onCompleted() async {
    if (_handlingCompletion) return;
    _handlingCompletion = true;
    try {
      final chapters = _playableChapters;
      final current = currentChapter.value;
      final index = current == null ? -1 : chapters.indexWhere((c) => c.id == current.id);
      if (index >= 0 && index + 1 < chapters.length) {
        await _setChapter(index + 1);
        await play();
      } else {
        await pause();
      }
    } finally {
      _handlingCompletion = false;
    }
  }

  @override
  Future<void> play() async {
    error.value = null;
    await player.play();
    _broadcastState();
  }

  @override
  Future<void> pause() async {
    await player.pause();
    _broadcastState();
    unawaited(_syncProgress());
  }

  @override
  Future<void> stop() async {
    unawaited(_syncProgress());
    await player.stop();
    await super.stop();
  }

  @override
  Future<void> seek(Duration position) async {
    await player.seek(position);
    _broadcastState();
  }

  Future<void> skipBy(Duration delta) async {
    final position = player.position + delta;
    final duration = player.duration;
    var target = position;
    if (target < Duration.zero) target = Duration.zero;
    if (duration != null && target > duration) target = duration;
    await seek(target);
  }

  @override
  Future<void> setSpeed(double speed) async {
    final clamped = speed.clamp(0.75, 2.0);
    await player.setSpeed(clamped);
    _broadcastState();
    unawaited(_syncProgress());
  }

  void setSleepTimer(Duration? duration) {
    _sleepTimer?.cancel();
    _sleepCountdown?.cancel();
    sleepRemaining.value = duration;
    if (duration == null) return;
    _sleepTimer = Timer(duration, () {
      unawaited(pause());
      sleepRemaining.value = null;
    });
    _sleepCountdown = Timer.periodic(const Duration(seconds: 1), (_) {
      final remaining = sleepRemaining.value;
      if (remaining == null) return;
      final next = remaining - const Duration(seconds: 1);
      sleepRemaining.value = next.isNegative ? Duration.zero : next;
    });
  }

  Future<void> playChapterById(int chapterId) async {
    final chapters = _playableChapters;
    final index = chapters.indexWhere((chapter) => chapter.id == chapterId);
    if (index >= 0) {
      final wasPlaying = player.playing;
      await _setChapter(index);
      if (wasPlaying || true) {
        await play();
      }
    }
  }

  Future<void> next() async {
    final chapters = _playableChapters;
    final current = currentChapter.value;
    final index = current == null ? -1 : chapters.indexWhere((c) => c.id == current.id);
    if (index >= 0 && index + 1 < chapters.length) {
      await _setChapter(index + 1);
      await play();
    }
  }

  Future<void> previous() async {
    final chapters = _playableChapters;
    final current = currentChapter.value;
    final index = current == null ? -1 : chapters.indexWhere((c) => c.id == current.id);
    if (index > 0) {
      await _setChapter(index - 1);
      await play();
    }
  }

  void _broadcastState() {
    final playing = player.playing;
    final processing = player.processingState;
    playbackState.add(
      PlaybackState(
        controls: [
          MediaControl.skipToPrevious,
          if (playing) MediaControl.pause else MediaControl.play,
          MediaControl.skipToNext,
        ],
        systemActions: const {
          MediaAction.seek,
          MediaAction.seekForward,
          MediaAction.seekBackward,
        },
        androidCompactActionIndices: const [0, 1, 2],
        processingState: switch (processing) {
          ProcessingState.idle => AudioProcessingState.idle,
          ProcessingState.loading => AudioProcessingState.loading,
          ProcessingState.buffering => AudioProcessingState.buffering,
          ProcessingState.ready => AudioProcessingState.ready,
          ProcessingState.completed => AudioProcessingState.completed,
        },
        playing: playing,
        updatePosition: player.position,
        bufferedPosition: player.bufferedPosition,
        speed: player.speed,
      ),
    );
  }

  Future<void> _syncProgress() async {
    final repository = _repository;
    final slug = _bookSlug;
    final chapter = currentChapter.value;
    if (repository == null || slug == null || chapter == null) return;
    final device = await _deviceService?.getIdentity();
    try {
      await repository.upsertAudiobookProgress({
        'book_slug': slug,
        'chapter_id': chapter.id,
        'position_seconds': player.position.inSeconds,
        'duration_seconds': (player.duration ?? Duration.zero).inSeconds,
        'playback_rate': player.speed,
        'listened_seconds': _listenedSeconds,
        if (device != null) 'device_id': device.deviceId,
      });
    } catch (_) {
      // Playback continues even if progress sync temporarily fails.
    }
  }

  Future<void> disposeHandler() async {
    _syncTimer?.cancel();
    _sleepTimer?.cancel();
    _sleepCountdown?.cancel();
    await _stateSubscription?.cancel();
    await player.dispose();
  }
}
