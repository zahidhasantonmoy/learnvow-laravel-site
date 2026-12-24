import 'dart:io';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/app_settings.dart';
import '../../../core/storage/key_value_store.dart';
import '../../../core/storage/local_database.dart';
import '../../../core/storage/secure_storage.dart';
import '../../catalog/models/catalog_models.dart';
import '../data/reader_repository.dart';
import '../models/reader_models.dart';

final offlineDownloadServiceProvider = Provider<OfflineDownloadService>((ref) {
  return OfflineDownloadService(
    repository: ref.watch(readerRepositoryProvider),
    database: ref.watch(localDatabaseProvider),
    store: ref.watch(keyValueStoreProvider),
  );
});

class OfflineDownloadService {
  OfflineDownloadService({
    required ReaderRepository repository,
    required LocalDatabase database,
    required KeyValueStore store,
    Future<Directory> Function()? directoryProvider,
    this.pollDelay = const Duration(seconds: 2),
    this.maxPollAttempts = 20,
  })  : _repository = repository,
        _database = database,
        _store = store,
        _directoryProvider = directoryProvider ?? getApplicationSupportDirectory;

  final ReaderRepository _repository;
  final LocalDatabase _database;
  final KeyValueStore _store;
  final Future<Directory> Function() _directoryProvider;
  final Duration pollDelay;
  final int maxPollAttempts;

  Future<DownloadRecord> downloadBook(
    BookDetail book, {
    void Function(double progress)? onProgress,
  }) async {
    onProgress?.call(0.05);
    OfflineDownloadResponse? response;
    for (var attempt = 0; attempt < maxPollAttempts; attempt++) {
      response = await _repository.requestOfflineDownload(book.slug);
      if (response.ready) break;
      if (attempt < maxPollAttempts - 1) {
        await Future<void>.delayed(pollDelay);
      }
    }
    if (response == null || !response.ready) {
      throw ApiException(
        message: 'Offline copy is still being prepared. Please try again shortly.',
        errorCode: 'offline_not_ready',
      );
    }
    onProgress?.call(0.25);

    final bytes = await _repository.downloadFile(response.url!);
    if (bytes.length < 4 || bytes[0] != 0x50 || bytes[1] != 0x4B) {
      throw ApiException(
        message: 'The downloaded file is not a valid EPUB archive.',
        errorCode: 'invalid_epub',
      );
    }
    onProgress?.call(0.75);

    final support = await _directoryProvider();
    final booksDir = Directory(p.join(support.path, 'books'));
    final coversDir = Directory(p.join(support.path, 'covers'));
    await booksDir.create(recursive: true);
    await coversDir.create(recursive: true);

    final targetFile = File(p.join(booksDir.path, '${book.slug}.epub'));
    final tempFile = File('${targetFile.path}.part');
    await tempFile.writeAsBytes(bytes, flush: true);
    if (await targetFile.exists()) {
      await targetFile.delete();
    }
    await tempFile.rename(targetFile.path);
    onProgress?.call(0.9);

    String? coverPath;
    final coverUrl = book.summary.covers.best;
    if (coverUrl != null && coverUrl.isNotEmpty) {
      try {
        final coverBytes = await _repository.downloadFile(coverUrl);
        if (coverBytes.isNotEmpty) {
          final coverFile = File(p.join(coversDir.path, '${book.slug}.img'));
          await coverFile.writeAsBytes(coverBytes, flush: true);
          coverPath = coverFile.path;
        }
      } catch (_) {
        // A missing cached cover must never fail the book download.
      }
    }

    final premium = !book.summary.isDrmFree &&
        (book.summary.isSubscriptionIncluded || book.cta.mode == 'premium');
    final cachedPremiumEnds = DateTime.tryParse(
      await _store.read(StorageKeys.premiumEndsAt) ?? '',
    );
    final record = DownloadRecord(
      slug: book.slug,
      bookId: book.summary.id,
      title: book.summary.title,
      author: book.summary.author?.penName ?? '',
      coverPath: coverPath,
      filePath: targetFile.path,
      source: premium ? 'subscription' : (book.summary.isDrmFree ? 'free' : 'owned'),
      isPremium: premium,
      isWatermarked: response.isWatermarked || !book.summary.isDrmFree,
      sizeBytes: bytes.length,
      downloadedAt: DateTime.now(),
      expiresAt: premium ? cachedPremiumEnds : null,
    );
    await _database.upsertDownload(record);
    onProgress?.call(1);
    return record;
  }

  Future<List<DownloadRecord>> list() => _database.listDownloads();

  Future<DownloadRecord?> find(String slug) => _database.findDownload(slug);

  Future<bool> isLocked(DownloadRecord record) async {
    if (!record.isPremium) return false;
    final cachedPremiumEnds = DateTime.tryParse(
      await _store.read(StorageKeys.premiumEndsAt) ?? '',
    );
    return record.lockedAt(DateTime.now(), cachedPremiumEnds);
  }

  Future<void> remove(DownloadRecord record) async {
    final file = File(record.filePath);
    if (await file.exists()) {
      await file.delete();
    }
    if (record.coverPath != null) {
      final cover = File(record.coverPath!);
      if (await cover.exists()) {
        await cover.delete();
      }
    }
    await _database.deleteDownload(record.slug);
  }
}

bool isDownloadableStatus(int statusCode, Map<String, dynamic> body) {
  if (statusCode == 200) return true;
  final map = asMap(body);
  return map['signed_url'] != null || map['download_url'] != null;
}
