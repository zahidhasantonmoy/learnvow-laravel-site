import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/storage/local_database.dart';
import '../data/reader_repository.dart';

final syncServiceProvider = Provider<SyncService>((ref) {
  final service = SyncService(
    database: ref.watch(localDatabaseProvider),
    repository: ref.watch(readerRepositoryProvider),
  );
  ref.onDispose(service.stop);
  return service;
});

class SyncService {
  SyncService({
    required LocalDatabase database,
    required ReaderRepository repository,
    Connectivity? connectivity,
  })  : _database = database,
        _repository = repository,
        _connectivity = connectivity ?? Connectivity();

  final LocalDatabase _database;
  final ReaderRepository _repository;
  final Connectivity _connectivity;
  final ValueNotifier<int> pendingCount = ValueNotifier<int>(0);
  StreamSubscription<List<ConnectivityResult>>? _subscription;
  bool _flushing = false;

  Future<void> start() async {
    await refreshPendingCount();
    try {
      _subscription ??= _connectivity.onConnectivityChanged.listen((results) {
        final online = results.any((result) => result != ConnectivityResult.none);
        if (online) {
          unawaited(flush());
        }
      });
    } catch (_) {
      // Connectivity events are unavailable in widget tests/desktop.
    }
    unawaited(flush());
  }

  Future<void> stop() async {
    await _subscription?.cancel();
    _subscription = null;
  }

  Future<void> refreshPendingCount() async {
    pendingCount.value = await _database.pendingCount();
  }

  Future<void> enqueueProgress({
    required String slug,
    required double percent,
    String? cfi,
    String? chapter,
    int? page,
    int? totalPages,
    int? readingSeconds,
  }) async {
    // Collapse repeated progress updates for the same book into one queued row.
    final pending = await _database.pendingOperations();
    for (final op in pending.reversed) {
      if (op.type == 'reading_progress' && op.payload['book_slug'] == slug) {
        await _database.completeOperation(op.id);
        break;
      }
    }
    await _database.enqueue('reading_progress', {
      'book_slug': slug,
      'percent': percent,
      'cfi': cfi,
      if (chapter != null) 'chapter': chapter,
      if (page != null) 'page': page,
      if (totalPages != null) 'total_pages': totalPages,
      if (readingSeconds != null) 'reading_seconds': readingSeconds,
    });
    await refreshPendingCount();
  }

  Future<void> enqueueBookmarkAdd({
    required String slug,
    required String cfi,
    String? chapter,
    int? page,
    String? label,
  }) async {
    await _database.enqueue('bookmark_add', {
      'book_slug': slug,
      'cfi': cfi,
      if (chapter != null) 'chapter': chapter,
      if (page != null) 'page': page,
      if (label != null) 'label': label,
    });
    await refreshPendingCount();
  }

  Future<void> enqueueHighlightAdd({
    required String slug,
    required String cfiRange,
    required String selectedText,
    required String color,
    String? note,
    String? chapter,
  }) async {
    await _database.enqueue('highlight_add', {
      'book_slug': slug,
      'cfi_range': cfiRange,
      'selected_text': selectedText,
      'color': color,
      if (note != null) 'note': note,
      if (chapter != null) 'chapter': chapter,
    });
    await refreshPendingCount();
  }

  Future<void> enqueueDelete({required String type, required int id}) async {
    await _database.enqueue(type, {'id': id});
    await refreshPendingCount();
  }

  Future<void> flush() async {
    if (_flushing) return;
    _flushing = true;
    try {
      final operations = await _database.pendingOperations();
      for (final op in operations) {
        try {
          switch (op.type) {
            case 'reading_progress':
              await _repository.upsertProgress(Map<String, dynamic>.from(op.payload));
            case 'bookmark_add':
              await _repository.addBookmark(
                slug: op.payload['book_slug']?.toString() ?? '',
                cfi: op.payload['cfi']?.toString() ?? '',
                chapter: op.payload['chapter']?.toString(),
                page: (op.payload['page'] as num?)?.toInt(),
                label: op.payload['label']?.toString(),
              );
            case 'bookmark_delete':
              await _repository.deleteBookmark((op.payload['id'] as num).toInt());
            case 'highlight_add':
              await _repository.addHighlight(
                slug: op.payload['book_slug']?.toString() ?? '',
                cfiRange: op.payload['cfi_range']?.toString() ?? '',
                selectedText: op.payload['selected_text']?.toString() ?? '',
                color: op.payload['color']?.toString() ?? 'yellow',
                note: op.payload['note']?.toString(),
                chapter: op.payload['chapter']?.toString(),
              );
            case 'highlight_delete':
              await _repository.deleteHighlight((op.payload['id'] as num).toInt());
            default:
              break;
          }
          await _database.completeOperation(op.id);
        } on ApiException catch (error) {
          if (error.isNetwork || error.statusCode == 429) {
            await _database.markAttempt(op.id);
            break;
          }
          if (error.statusCode == 404 || error.statusCode == 403 || error.statusCode == 422) {
            // Permanent failures should not block newer operations forever.
            await _database.completeOperation(op.id);
          } else {
            await _database.markAttempt(op.id);
          }
        } catch (_) {
          await _database.markAttempt(op.id);
        }
      }
    } finally {
      _flushing = false;
      await refreshPendingCount();
    }
  }
}
