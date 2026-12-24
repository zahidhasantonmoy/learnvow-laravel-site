import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/local_database.dart';
import '../models/reader_models.dart';

final localDatabaseProvider = Provider<LocalDatabase>(
  (ref) => throw UnimplementedError('localDatabaseProvider must be overridden'),
);

final readerRepositoryProvider = Provider<ReaderRepository>(
  (ref) => ReaderRepository(
    ref.watch(apiClientProvider),
    ref.watch(localDatabaseProvider),
  ),
);

class ReaderRepository {
  ReaderRepository(this._api, this._db);

  final ApiClient _api;
  final LocalDatabase _db;

  Future<ReaderSession> createReaderSession(
    String slug, {
    int? chapter,
    String? cfi,
  }) async {
    final response = await _api.post('/reader-session', data: {
      'book_slug': slug,
      if (chapter != null) 'chapter': chapter,
      if (cfi != null && cfi.isNotEmpty) 'cfi': cfi,
    });
    return ReaderSession.fromJson(asMap(response.data));
  }

  Future<ReadingProgressData?> showProgress(String slug) async {
    final response = await _api.get('/reading-progress/$slug');
    final data = asMap(response.data)['data'];
    if (data is! Map) return null;
    return ReadingProgressData.fromJson(Map<String, dynamic>.from(data));
  }

  Future<void> upsertProgress(Map<String, dynamic> payload) async {
    await _api.post('/reading-progress', data: payload);
  }

  Future<NotebookData> notebook(String slug) async {
    final response = await _api.get('/notes', query: {'book_slug': slug});
    return NotebookData.fromJson(asMap(response.data));
  }

  Future<BookmarkModel> addBookmark({
    required String slug,
    required String cfi,
    String? chapter,
    int? page,
    String? label,
  }) async {
    final response = await _api.post('/bookmarks', data: {
      'book_slug': slug,
      'cfi': cfi,
      if (chapter != null && chapter.isNotEmpty) 'chapter': chapter,
      if (page != null) 'page': page,
      if (label != null && label.isNotEmpty) 'label': label,
    });
    return BookmarkModel.fromJson(asMap(asMap(response.data)['data']));
  }

  Future<void> deleteBookmark(int id) async {
    await _api.delete('/bookmarks/$id');
  }

  Future<HighlightModel> addHighlight({
    required String slug,
    required String cfiRange,
    required String selectedText,
    required String color,
    String? note,
    String? chapter,
  }) async {
    final response = await _api.post('/highlights', data: {
      'book_slug': slug,
      'cfi_range': cfiRange,
      'selected_text': selectedText,
      'color': color,
      if (note != null && note.isNotEmpty) 'note': note,
      if (chapter != null && chapter.isNotEmpty) 'chapter': chapter,
    });
    return HighlightModel.fromJson(asMap(asMap(response.data)['data']));
  }

  Future<HighlightModel> updateHighlight(int id, {String? color, String? note}) async {
    final response = await _api.patch('/highlights/$id', data: {
      if (color != null) 'color': color,
      if (note != null) 'note': note,
    });
    return HighlightModel.fromJson(asMap(asMap(response.data)['data']));
  }

  Future<void> deleteHighlight(int id) async {
    await _api.delete('/highlights/$id');
  }

  Future<DictionaryResult> lookupWord(String word) async {
    final clean = word.trim();
    if (clean.isEmpty) return const DictionaryResult(found: false, word: '');
    try {
      final response = await _api.get('/dictionary', query: {'word': clean});
      final map = asMap(response.data);
      await _db.cacheDictionary(clean, map);
      return DictionaryResult.fromJson(map);
    } on ApiException catch (error) {
      if (!error.isNetwork) rethrow;
      final cached = await _db.readDictionary(clean);
      if (cached == null) {
        return DictionaryResult(found: false, word: clean, offline: true);
      }
      return DictionaryResult.fromJson(cached, offline: true);
    }
  }

  Future<AudiobookData> audiobookChapters(String slug) async {
    final response = await _api.get('/books/$slug/audiobook/chapters');
    return AudiobookData.fromJson(asMap(response.data));
  }

  Future<AudiobookProgressModel?> audiobookProgress(String slug) async {
    final response = await _api.get('/audiobook-progress/$slug');
    final data = asMap(response.data)['data'];
    if (data is! Map) return null;
    return AudiobookProgressModel.fromJson(Map<String, dynamic>.from(data));
  }

  Future<void> upsertAudiobookProgress(Map<String, dynamic> payload) async {
    await _api.post('/audiobook-progress', data: payload);
  }

  Future<OfflineDownloadResponse> requestOfflineDownload(String slug) async {
    final response = await _api.post('/books/$slug/offline-download');
    return OfflineDownloadResponse.fromJson(asMap(response.data));
  }

  Future<List<Map<String, dynamic>>> offlineDownloads() async {
    final response = await _api.get('/offline-downloads');
    return asMapList(asMap(response.data)['data']);
  }

  Future<List<int>> downloadFile(String url) async {
    final response = await _api.downloadBytes(url);
    return response.data ?? const [];
  }
}
