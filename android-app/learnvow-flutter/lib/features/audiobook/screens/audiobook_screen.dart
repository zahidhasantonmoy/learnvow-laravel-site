import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:just_audio/just_audio.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/widgets/common.dart';
import '../../reader/data/reader_repository.dart';
import '../../reader/models/reader_models.dart';
import '../data/audio_handler.dart';

class AudiobookScreen extends ConsumerStatefulWidget {
  const AudiobookScreen({super.key, required this.slug});

  final String slug;

  @override
  ConsumerState<AudiobookScreen> createState() => _AudiobookScreenState();
}

class _AudiobookScreenState extends ConsumerState<AudiobookScreen> {
  bool _loading = true;
  String? _error;
  AudiobookData? _data;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final repository = ref.read(readerRepositoryProvider);
      final data = await repository.audiobookChapters(widget.slug);
      AudiobookProgressModel? progress;
      try {
        progress = await repository.audiobookProgress(widget.slug);
      } catch (_) {}
      if (!mounted) return;
      setState(() {
        _data = data;
        _loading = false;
      });
      final handler = ref.read(audioHandlerProvider);
      await handler.load(
        data,
        startChapterId: progress?.chapterId,
        initialPosition: Duration(seconds: progress?.positionSeconds ?? 0),
        speed: progress?.playbackRate ?? 1,
      );
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = friendlyError(context, error);
        _loading = false;
      });
    }
  }

  Future<void> _showSleepTimer(AudioHandlerAccess access) async {
    final handler = access.handler;
    final selected = await showModalBottomSheet<Duration?>(
      context: context,
      builder: (sheetContext) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(title: Text(context.l10n.sleepTimer, style: Theme.of(context).textTheme.titleLarge)),
            for (final minutes in const [15, 30, 45, 60])
              ListTile(
                leading: const Icon(Icons.timer_outlined),
                title: Text('$minutes ${context.l10n.minutes}'),
                onTap: () => Navigator.pop(sheetContext, Duration(minutes: minutes)),
              ),
            ListTile(
              leading: const Icon(Icons.timer_off_outlined),
              title: Text(context.isBengali ? 'বন্ধ করুন' : 'Turn off'),
              onTap: () => Navigator.pop(sheetContext, Duration.zero),
            ),
          ],
        ),
      ),
    );
    if (selected == null) return;
    handler.setSleepTimer(selected == Duration.zero ? null : selected);
  }

  @override
  Widget build(BuildContext context) {
    final l10n = context.l10n;
    final handler = ref.watch(audioHandlerProvider);
    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.audio),
        actions: [
          IconButton(
            tooltip: l10n.notebook,
            onPressed: () => context.push('/reader/${widget.slug}/notebook'),
            icon: const Icon(Icons.edit_note_rounded),
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? AppErrorView(message: _error!, onRetry: _load)
              : _buildPlayer(context, handler),
    );
  }

  Widget _buildPlayer(BuildContext context, LearnVowAudioHandler handler) {
    final l10n = context.l10n;
    final data = _data;
    final duration = handler.player.duration ?? Duration.zero;
    return Column(
      children: [
        Expanded(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(20, 20, 20, 24),
            children: [
              Center(
                child: Container(
                  width: 180,
                  height: 240,
                  decoration: BoxDecoration(
                    color: Theme.of(context).colorScheme.primaryContainer,
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: Icon(Icons.headphones_rounded, size: 72, color: Theme.of(context).colorScheme.onPrimaryContainer),
                ),
              ),
              const SizedBox(height: 18),
              Text(
                data?.bookSlug ?? widget.slug,
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.bodySmall,
              ),
              const SizedBox(height: 8),
              ValueListenableBuilder<AudioChapter?>(
                valueListenable: handler.currentChapter,
                builder: (context, chapter, _) => Column(
                  children: [
                    Text(
                      chapter?.title ?? l10n.noChapters,
                      textAlign: TextAlign.center,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                    if (chapter != null && !chapter.unlocked)
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Text(l10n.featureUnavailable, style: const TextStyle(color: AppColors.warning)),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              ValueListenableBuilder<String?>(
                valueListenable: handler.error,
                builder: (context, error, _) {
                  if (error == null) return const SizedBox.shrink();
                  final message = error == 'no_chapters'
                      ? l10n.noChapters
                      : (error == 'chapter_locked' ? l10n.featureUnavailable : l10n.unavailableOffline);
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 8),
                    child: Text(message, textAlign: TextAlign.center, style: const TextStyle(color: AppColors.error)),
                  );
                },
              ),
              StreamBuilder<Duration>(
                stream: handler.player.positionStream,
                builder: (context, snapshot) {
                  final position = snapshot.data ?? Duration.zero;
                  final maxMs = duration.inMilliseconds > 0 ? duration.inMilliseconds.toDouble() : 1.0;
                  final value = position.inMilliseconds.clamp(0, maxMs.toInt()).toDouble();
                  return Column(
                    children: [
                      Slider(
                        value: value,
                        max: maxMs,
                        onChanged: (next) => handler.seek(Duration(milliseconds: next.round())),
                      ),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(_formatDuration(position), style: Theme.of(context).textTheme.bodySmall),
                          Text(_formatDuration(duration), style: Theme.of(context).textTheme.bodySmall),
                        ],
                      ),
                    ],
                  );
                },
              ),
              const SizedBox(height: 8),
              StreamBuilder<PlayerState>(
                stream: handler.player.playerStateStream,
                builder: (context, snapshot) {
                  final state = snapshot.data;
                  final playing = state?.playing ?? false;
                  final buffering = state?.processingState == ProcessingState.loading || state?.processingState == ProcessingState.buffering;
                  return Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      IconButton(
                        tooltip: l10n.skipBack,
                        iconSize: 32,
                        onPressed: () => handler.skipBy(const Duration(seconds: -15)),
                        icon: const Icon(Icons.replay_10_rounded),
                      ),
                      const SizedBox(width: 8),
                      IconButton.filled(
                        iconSize: 40,
                        tooltip: playing ? l10n.pause : l10n.play,
                        onPressed: buffering ? null : () => playing ? handler.pause() : handler.play(),
                        icon: Icon(playing ? Icons.pause_rounded : Icons.play_arrow_rounded),
                      ),
                      const SizedBox(width: 8),
                      IconButton(
                        tooltip: l10n.skipForward,
                        iconSize: 32,
                        onPressed: () => handler.skipBy(const Duration(seconds: 15)),
                        icon: const Icon(Icons.forward_10_rounded),
                      ),
                    ],
                  );
                },
              ),
              const SizedBox(height: 10),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  StreamBuilder<double>(
                    stream: handler.player.speedStream,
                    builder: (context, snapshot) {
                      final speed = snapshot.data ?? 1.0;
                      return PopupMenuButton<double>(
                        tooltip: l10n.speed,
                        initialValue: speed,
                        onSelected: handler.setSpeed,
                        itemBuilder: (context) => [
                          for (final value in const [0.75, 1.0, 1.25, 1.5, 1.75, 2.0])
                            PopupMenuItem(value: value, child: Text('${value}x')),
                        ],
                        child: Padding(
                          padding: const EdgeInsets.all(10),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.speed_rounded, size: 20),
                              const SizedBox(width: 6),
                              Text('${speed}x', style: Theme.of(context).textTheme.labelLarge),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                  const SizedBox(width: 12),
                  ValueListenableBuilder<Duration?>(
                    valueListenable: handler.sleepRemaining,
                    builder: (context, remaining, _) => TextButton.icon(
                      onPressed: () => _showSleepTimer(AudioHandlerAccess(handler)),
                      icon: const Icon(Icons.bedtime_outlined),
                      label: Text(
                        remaining == null
                            ? l10n.sleepTimer
                            : '${l10n.sleepTimer} · ${_formatDuration(remaining)}',
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        if ((data?.chapters ?? const []).isNotEmpty)
          Container(
            constraints: const BoxConstraints(maxHeight: 250),
            decoration: BoxDecoration(
              color: Theme.of(context).colorScheme.surface,
              border: Border(top: BorderSide(color: Theme.of(context).colorScheme.outlineVariant)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
                  child: Text(l10n.chapters, style: Theme.of(context).textTheme.titleMedium),
                ),
                Flexible(
                  child: ListView.builder(
                    shrinkWrap: true,
                    itemCount: data!.chapters.length,
                    itemBuilder: (context, index) {
                      final chapter = data.chapters[index];
                      return ValueListenableBuilder<AudioChapter?>(
                        valueListenable: handler.currentChapter,
                        builder: (context, current, _) {
                          final selected = current?.id == chapter.id;
                          return ListTile(
                            dense: true,
                            selected: selected,
                            leading: Icon(
                              !chapter.unlocked || !chapter.hasAudio
                                  ? Icons.lock_outline_rounded
                                  : (selected ? Icons.graphic_eq_rounded : Icons.play_circle_outline_rounded),
                            ),
                            title: Text(chapter.title, maxLines: 1, overflow: TextOverflow.ellipsis),
                            subtitle: chapter.durationSeconds == null
                                ? null
                                : Text(_formatDuration(Duration(seconds: chapter.durationSeconds!))),
                            onTap: chapter.unlocked && chapter.hasAudio
                                ? () => handler.playChapterById(chapter.id)
                                : null,
                          );
                        },
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }

  String _formatDuration(Duration duration) {
    final minutes = duration.inMinutes.remainder(60).toString().padLeft(2, '0');
    final seconds = duration.inSeconds.remainder(60).toString().padLeft(2, '0');
    final hours = duration.inHours;
    return hours > 0 ? '$hours:$minutes:$seconds' : '$minutes:$seconds';
  }
}

class AudioHandlerAccess {
  const AudioHandlerAccess(this.handler);

  final LearnVowAudioHandler handler;
}
