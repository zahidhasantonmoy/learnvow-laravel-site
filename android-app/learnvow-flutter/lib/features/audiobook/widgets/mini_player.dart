import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:just_audio/just_audio.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/theme/app_colors.dart';
import '../data/audio_handler.dart';

class MiniPlayer extends ConsumerWidget {
  const MiniPlayer({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final handler = ref.watch(audioHandlerProvider);
    return ValueListenableBuilder(
      valueListenable: handler.audiobook,
      builder: (context, data, _) {
        if (data == null) return const SizedBox.shrink();
        return ValueListenableBuilder(
          valueListenable: handler.currentChapter,
          builder: (context, chapter, _) {
            if (chapter == null) return const SizedBox.shrink();
            return Material(
              color: Theme.of(context).colorScheme.surface,
              child: InkWell(
                onTap: () => context.push('/audiobook/${data.bookSlug}'),
                child: Container(
                  decoration: BoxDecoration(
                    border: Border(top: BorderSide(color: Theme.of(context).colorScheme.outlineVariant)),
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      StreamBuilder<Duration>(
                        stream: handler.player.positionStream,
                        builder: (context, snapshot) {
                          final duration = handler.player.duration;
                          final position = snapshot.data ?? Duration.zero;
                          final total = duration?.inMilliseconds ?? 0;
                          final value = total > 0 ? (position.inMilliseconds / total).clamp(0.0, 1.0) : 0.0;
                          return LinearProgressIndicator(value: value, minHeight: 2, backgroundColor: AppColors.border);
                        },
                      ),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        child: Row(
                          children: [
                            Icon(Icons.headphones_rounded, color: Theme.of(context).colorScheme.primary),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(chapter.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: Theme.of(context).textTheme.labelLarge),
                                  Text(context.l10n.audio, style: Theme.of(context).textTheme.bodySmall),
                                ],
                              ),
                            ),
                            StreamBuilder<PlayerState>(
                              stream: handler.player.playerStateStream,
                              builder: (context, snapshot) {
                                final playing = snapshot.data?.playing ?? false;
                                return IconButton(
                                  tooltip: playing ? context.l10n.pause : context.l10n.play,
                                  onPressed: () => playing ? handler.pause() : handler.play(),
                                  icon: Icon(playing ? Icons.pause_circle_filled_rounded : Icons.play_circle_filled_rounded, size: 34),
                                );
                              },
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            );
          },
        );
      },
    );
  }
}
