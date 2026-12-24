import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:learnvow_flutter/core/network/api_exception.dart';
import 'package:learnvow_flutter/core/storage/key_value_store.dart';
import 'package:learnvow_flutter/core/storage/local_database.dart';
import 'package:learnvow_flutter/features/catalog/models/catalog_models.dart';
import 'package:learnvow_flutter/features/reader/data/offline_download_service.dart';
import 'package:learnvow_flutter/features/reader/data/offline_reader_server.dart';
import 'package:learnvow_flutter/features/reader/data/reader_repository.dart';
import 'package:learnvow_flutter/features/reader/data/sync_service.dart';
import 'package:learnvow_flutter/features/reader/models/reader_models.dart';
import 'package:mocktail/mocktail.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

class MockReaderRepository extends Mock implements ReaderRepository {}

void main() {
  sqfliteFfiInit();

  setUp(() {
    LocalDatabase.factoryOverride = databaseFactoryFfi;
    LocalDatabase.pathOverride = inMemoryDatabasePath;
  });

  tearDown(() {
    LocalDatabase.factoryOverride = null;
    LocalDatabase.pathOverride = null;
  });

  test('LocalDatabase stores downloads, progress and sync queue', () async {
    final db = await LocalDatabase.open();
    final record = DownloadRecord(
      slug: 'boi',
      bookId: 1,
      title: 'বই',
      author: 'লেখক',
      filePath: 'C:/tmp/boi.epub',
      source: 'subscription',
      isPremium: true,
      isWatermarked: true,
      sizeBytes: 123,
      downloadedAt: DateTime.utc(2026, 1, 1),
      expiresAt: DateTime.utc(2026, 1, 2),
    );
    await db.upsertDownload(record);
    expect((await db.findDownload('boi'))!.title, 'বই');
    await db.updateDownloadProgress('boi', 42);
    expect((await db.findDownload('boi'))!.progressPercent, 42);

    await db.enqueue('reading_progress', {'book_slug': 'boi', 'percent': 10});
    await db.enqueue('bookmark_add', {'book_slug': 'boi', 'cfi': 'epubcfi(/6/2)'});
    expect(await db.pendingCount(), 2);
    final pending = await db.pendingOperations();
    await db.completeOperation(pending.first.id);
    expect(await db.pendingCount(), 1);

    await db.cacheDictionary('শব্দ', {'found': true, 'word': 'শব্দ'});
    expect((await db.readDictionary('শব্দ'))!['found'], true);
    await db.deleteDownload('boi');
    expect(await db.listDownloads(), isEmpty);
    await db.close();
  });

  test('premium offline downloads lock after premium expiry but owned do not', () {
    final now = DateTime.utc(2026, 6, 1);
    final premium = DownloadRecord(
      slug: 'p',
      bookId: 1,
      title: 'P',
      author: 'A',
      filePath: 'p.epub',
      source: 'subscription',
      isPremium: true,
      isWatermarked: true,
      sizeBytes: 1,
      downloadedAt: DateTime.utc(2026, 1, 1),
    );
    expect(premium.lockedAt(now, DateTime.utc(2026, 7, 1)), isFalse);
    expect(premium.lockedAt(now, DateTime.utc(2026, 5, 1)), isTrue);

    final owned = DownloadRecord(
      slug: 'o',
      bookId: 2,
      title: 'O',
      author: 'A',
      filePath: 'o.epub',
      source: 'owned',
      isPremium: false,
      isWatermarked: true,
      sizeBytes: 1,
      downloadedAt: DateTime.utc(2026, 1, 1),
    );
    expect(owned.lockedAt(now, DateTime.utc(2020, 1, 1)), isFalse);
  });

  test('SyncService collapses progress and flushes queued work', () async {
    final db = await LocalDatabase.open();
    final repo = MockReaderRepository();
    when(() => repo.upsertProgress(any())).thenAnswer((_) async {});
    when(() => repo.addBookmark(
          slug: any(named: 'slug'),
          cfi: any(named: 'cfi'),
          chapter: any(named: 'chapter'),
          page: any(named: 'page'),
          label: any(named: 'label'),
        )).thenAnswer((_) async => const BookmarkModel(id: 1, cfi: 'x'));
    final sync = SyncService(database: db, repository: repo);

    await sync.enqueueProgress(slug: 'boi', percent: 10);
    await sync.enqueueProgress(slug: 'boi', percent: 45);
    await sync.enqueueBookmarkAdd(slug: 'boi', cfi: 'epubcfi(/6/2)');
    expect(await db.pendingCount(), 2);

    await sync.flush();
    verify(() => repo.upsertProgress(any())).called(1);
    verify(() => repo.addBookmark(
          slug: 'boi',
          cfi: 'epubcfi(/6/2)',
          chapter: null,
          page: null,
          label: null,
        )).called(1);
    expect(await db.pendingCount(), 0);
    expect(sync.pendingCount.value, 0);
    await db.close();
  });

  test('SyncService keeps network failures queued for retry', () async {
    final db = await LocalDatabase.open();
    final repo = MockReaderRepository();
    when(() => repo.upsertProgress(any())).thenThrow(
      ApiException(message: 'offline', isNetwork: true),
    );
    final sync = SyncService(database: db, repository: repo);
    await sync.enqueueProgress(slug: 'boi', percent: 12);
    await sync.flush();
    expect(await db.pendingCount(), 1);
    await db.close();
  });

  test('OfflineDownloadService validates EPUB, stores file and removes it', () async {
    final temp = await Directory.systemTemp.createTemp('lv_offline_test');
    final db = await LocalDatabase.open();
    final store = MemoryKeyValueStore();
    final repo = MockReaderRepository();
    when(() => repo.requestOfflineDownload('boi')).thenAnswer(
      (_) async => const OfflineDownloadResponse(
        isWatermarked: true,
        signedUrl: 'https://example.test/file.epub',
      ),
    );
    when(() => repo.downloadFile('https://example.test/file.epub')).thenAnswer((_) async => [0x50, 0x4B, 3, 4]);
    when(() => repo.downloadFile('https://cdn.test/cover.jpg')).thenThrow(
      ApiException(message: 'offline', isNetwork: true),
    );
    final service = OfflineDownloadService(
      repository: repo,
      database: db,
      store: store,
      directoryProvider: () async => temp,
      pollDelay: Duration.zero,
    );
    final detail = BookDetail.fromJson({
      'id': 1,
      'title': 'বই',
      'slug': 'boi',
      'price_bdt': 10000,
      'is_free': false,
      'is_subscription_included': true,
      'covers': {'card': 'https://cdn.test/cover.jpg'},
      'cta': {'mode': 'premium'},
    });
    final record = await service.downloadBook(detail);
    expect(record.isPremium, isTrue);
    expect(await File(record.filePath).exists(), isTrue);
    expect((await service.list()).single.slug, 'boi');
    await service.remove(record);
    expect(await File(record.filePath).exists(), isFalse);
    expect(await service.list(), isEmpty);
    await db.close();
    await temp.delete(recursive: true);
  });

  test('OfflineDownloadService rejects non-EPUB bytes', () async {
    final temp = await Directory.systemTemp.createTemp('lv_offline_bad');
    final db = await LocalDatabase.open();
    final repo = MockReaderRepository();
    when(() => repo.requestOfflineDownload('bad')).thenAnswer(
      (_) async => const OfflineDownloadResponse(signedUrl: 'https://example.test/bad.epub'),
    );
    when(() => repo.downloadFile('https://example.test/bad.epub')).thenAnswer((_) async => [1, 2, 3, 4]);
    final service = OfflineDownloadService(
      repository: repo,
      database: db,
      store: MemoryKeyValueStore(),
      directoryProvider: () async => temp,
      pollDelay: Duration.zero,
    );
    final detail = BookDetail.fromJson({
      'id': 1,
      'title': 'Bad',
      'slug': 'bad',
      'price_bdt': 0,
      'is_free': true,
      'cta': {'mode': 'guest'},
    });
    await expectLater(service.downloadBook(detail), throwsA(isA<ApiException>()));
    await db.close();
    await temp.delete(recursive: true);
  });

  test('OfflineReaderServer enforces token, allowlist and method rules', () async {
    final temp = await Directory.systemTemp.createTemp('lv_reader_server');
    final epub = File('${temp.path}/book.epub');
    await epub.writeAsBytes([0x50, 0x4B, 3, 4, 9]);
    final server = OfflineReaderServer(
      assetLoader: (asset) async => 'asset:$asset'.codeUnits,
    );
    final indexUrl = await server.start(bookFilePath: epub.path);
    final uri = Uri.parse(indexUrl);
    final client = HttpClient();

    Future<HttpClientResponse> send(String method, String path) async {
      final request = await client.openUrl(method, uri.replace(path: path));
      return request.close();
    }

    final index = await send('GET', uri.path);
    expect(index.statusCode, 200);
    expect(await index.transform(const SystemEncoding().decoder).join(), 'asset:assets/reader/index.html');

    final wrongToken = await send('GET', '/wrong/index.html');
    expect(wrongToken.statusCode, 403);
    await wrongToken.drain<void>();

    final traversal = await send('GET', '/${uri.pathSegments.first}/../secret');
    expect(traversal.statusCode, 403);
    await traversal.drain<void>();

    final missing = await send('GET', '/${uri.pathSegments.first}/nope.txt');
    expect(missing.statusCode, 404);
    await missing.drain<void>();

    final post = await send('POST', uri.path);
    expect(post.statusCode, 405);
    await post.drain<void>();

    final book = await send('GET', '/${uri.pathSegments.first}/book.epub');
    expect(book.statusCode, 200);
    final bytes = await book.fold<List<int>>(<int>[], (acc, chunk) => acc..addAll(chunk));
    expect(bytes, [0x50, 0x4B, 3, 4, 9]);

    client.close(force: true);
    await server.close();
    expect(server.isRunning, isFalse);
    await temp.delete(recursive: true);
  });
}
