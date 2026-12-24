import 'dart:convert';

import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';
import 'package:sqflite/sqflite.dart';

class DownloadRecord {
  const DownloadRecord({
    required this.slug,
    required this.bookId,
    required this.title,
    required this.author,
    this.coverPath,
    required this.filePath,
    required this.source,
    required this.isPremium,
    required this.isWatermarked,
    required this.sizeBytes,
    required this.downloadedAt,
    this.expiresAt,
    this.progressPercent = 0,
  });

  final String slug;
  final int bookId;
  final String title;
  final String author;
  final String? coverPath;
  final String filePath;
  final String source;
  final bool isPremium;
  final bool isWatermarked;
  final int sizeBytes;
  final DateTime downloadedAt;
  final DateTime? expiresAt;
  final double progressPercent;

  bool lockedAt(DateTime now, DateTime? premiumEndsAt) {
    if (!isPremium) return false;
    final expiry = expiresAt ?? premiumEndsAt;
    return expiry != null && expiry.isBefore(now);
  }

  Map<String, Object?> toMap() => {
        'slug': slug,
        'book_id': bookId,
        'title': title,
        'author': author,
        'cover_path': coverPath,
        'file_path': filePath,
        'source': source,
        'is_premium': isPremium ? 1 : 0,
        'is_watermarked': isWatermarked ? 1 : 0,
        'size_bytes': sizeBytes,
        'downloaded_at': downloadedAt.toIso8601String(),
        'expires_at': expiresAt?.toIso8601String(),
        'progress_percent': progressPercent,
      };

  factory DownloadRecord.fromMap(Map<String, Object?> map) => DownloadRecord(
        slug: map['slug'] as String,
        bookId: (map['book_id'] as num).toInt(),
        title: map['title'] as String? ?? '',
        author: map['author'] as String? ?? '',
        coverPath: map['cover_path'] as String?,
        filePath: map['file_path'] as String,
        source: map['source'] as String? ?? 'owned',
        isPremium: (map['is_premium'] as num?)?.toInt() == 1,
        isWatermarked: (map['is_watermarked'] as num?)?.toInt() == 1,
        sizeBytes: (map['size_bytes'] as num?)?.toInt() ?? 0,
        downloadedAt: DateTime.tryParse(map['downloaded_at'] as String? ?? '') ??
            DateTime.fromMillisecondsSinceEpoch(0),
        expiresAt: DateTime.tryParse(map['expires_at'] as String? ?? ''),
        progressPercent: (map['progress_percent'] as num?)?.toDouble() ?? 0,
      );
}

class SyncOperation {
  const SyncOperation({
    required this.id,
    required this.type,
    required this.payload,
    required this.createdAt,
  });

  final int id;
  final String type;
  final Map<String, dynamic> payload;
  final DateTime createdAt;
}

class LocalDatabase {
  LocalDatabase._(this._db);

  final Database _db;
  static DatabaseFactory? factoryOverride;
  static String? pathOverride;

  static Future<LocalDatabase> open() async {
    final DatabaseFactory factory = factoryOverride ?? databaseFactory;
    final String path;
    if (pathOverride != null) {
      path = pathOverride!;
    } else {
      final dir = await getApplicationSupportDirectory();
      path = p.join(dir.path, 'learnvow.db');
    }
    final db = await factory.openDatabase(
      path,
      options: OpenDatabaseOptions(
        version: 1,
        onCreate: (db, version) async {
          await db.execute('''
            CREATE TABLE downloads (
              slug TEXT PRIMARY KEY,
              book_id INTEGER NOT NULL,
              title TEXT NOT NULL,
              author TEXT NOT NULL,
              cover_path TEXT,
              file_path TEXT NOT NULL,
              source TEXT NOT NULL,
              is_premium INTEGER NOT NULL DEFAULT 0,
              is_watermarked INTEGER NOT NULL DEFAULT 0,
              size_bytes INTEGER NOT NULL DEFAULT 0,
              downloaded_at TEXT NOT NULL,
              expires_at TEXT,
              progress_percent REAL NOT NULL DEFAULT 0
            )
          ''');
          await db.execute('''
            CREATE TABLE sync_queue (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              type TEXT NOT NULL,
              payload TEXT NOT NULL,
              created_at TEXT NOT NULL,
              attempts INTEGER NOT NULL DEFAULT 0
            )
          ''');
          await db.execute('''
            CREATE TABLE dictionary_cache (
              word TEXT PRIMARY KEY,
              payload TEXT NOT NULL,
              cached_at TEXT NOT NULL
            )
          ''');
        },
      ),
    );
    return LocalDatabase._(db);
  }

  Future<void> upsertDownload(DownloadRecord record) async {
    await _db.insert(
      'downloads',
      record.toMap(),
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  Future<List<DownloadRecord>> listDownloads() async {
    final rows = await _db.query('downloads', orderBy: 'downloaded_at DESC');
    return rows.map(DownloadRecord.fromMap).toList();
  }

  Future<DownloadRecord?> findDownload(String slug) async {
    final rows = await _db.query(
      'downloads',
      where: 'slug = ?',
      whereArgs: [slug],
      limit: 1,
    );
    return rows.isEmpty ? null : DownloadRecord.fromMap(rows.first);
  }

  Future<void> deleteDownload(String slug) async {
    await _db.delete('downloads', where: 'slug = ?', whereArgs: [slug]);
  }

  Future<void> updateDownloadProgress(String slug, double percent) async {
    await _db.update(
      'downloads',
      {'progress_percent': percent},
      where: 'slug = ?',
      whereArgs: [slug],
    );
  }

  Future<void> enqueue(String type, Map<String, dynamic> payload) async {
    await _db.insert('sync_queue', {
      'type': type,
      'payload': jsonEncode(payload),
      'created_at': DateTime.now().toUtc().toIso8601String(),
    });
  }

  Future<List<SyncOperation>> pendingOperations() async {
    final rows = await _db.query('sync_queue', orderBy: 'id ASC', limit: 100);
    return rows
        .map(
          (row) => SyncOperation(
            id: (row['id'] as num).toInt(),
            type: row['type'] as String,
            payload: jsonDecode(row['payload'] as String) as Map<String, dynamic>,
            createdAt: DateTime.tryParse(row['created_at'] as String? ?? '') ??
                DateTime.fromMillisecondsSinceEpoch(0),
          ),
        )
        .toList();
  }

  Future<void> completeOperation(int id) async {
    await _db.delete('sync_queue', where: 'id = ?', whereArgs: [id]);
  }

  Future<void> markAttempt(int id) async {
    await _db.rawUpdate(
      'UPDATE sync_queue SET attempts = attempts + 1 WHERE id = ?',
      [id],
    );
  }

  Future<int> pendingCount() async {
    final result = await _db.rawQuery('SELECT COUNT(*) AS c FROM sync_queue');
    return (result.first['c'] as num?)?.toInt() ?? 0;
  }

  Future<void> cacheDictionary(String word, Map<String, dynamic> payload) async {
    await _db.insert(
      'dictionary_cache',
      {
        'word': word.toLowerCase(),
        'payload': jsonEncode(payload),
        'cached_at': DateTime.now().toUtc().toIso8601String(),
      },
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  Future<Map<String, dynamic>?> readDictionary(String word) async {
    final rows = await _db.query(
      'dictionary_cache',
      where: 'word = ?',
      whereArgs: [word.toLowerCase()],
      limit: 1,
    );
    if (rows.isEmpty) return null;
    return jsonDecode(rows.first['payload'] as String) as Map<String, dynamic>;
  }

  Future<void> clearAll() async {
    await _db.delete('downloads');
    await _db.delete('sync_queue');
    await _db.delete('dictionary_cache');
  }

  Future<void> close() => _db.close();
}
