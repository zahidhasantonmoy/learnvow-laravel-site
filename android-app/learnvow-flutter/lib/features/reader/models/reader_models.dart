class ReaderSession {
  const ReaderSession({required this.url, this.expiresAt});

  final String url;
  final DateTime? expiresAt;

  factory ReaderSession.fromJson(Map<String, dynamic> json) => ReaderSession(
        url: json['url']?.toString() ?? '',
        expiresAt: DateTime.tryParse(json['expires_at']?.toString() ?? ''),
      );
}

class ReadingProgressData {
  const ReadingProgressData({
    this.cfi,
    this.percent = 0,
    this.chapter,
    this.page,
    this.totalPages,
    this.readingSeconds = 0,
    this.lastReadAt,
  });

  final String? cfi;
  final double percent;
  final String? chapter;
  final int? page;
  final int? totalPages;
  final int readingSeconds;
  final DateTime? lastReadAt;

  factory ReadingProgressData.fromJson(Map<String, dynamic> json) => ReadingProgressData(
        cfi: json['cfi']?.toString(),
        percent: (json['percent'] as num?)?.toDouble() ?? 0,
        chapter: json['chapter']?.toString(),
        page: (json['page'] as num?)?.toInt(),
        totalPages: (json['total_pages'] as num?)?.toInt(),
        readingSeconds: (json['reading_seconds'] as num?)?.toInt() ?? 0,
        lastReadAt: DateTime.tryParse(json['last_read_at']?.toString() ?? ''),
      );
}

class BookmarkModel {
  const BookmarkModel({
    required this.id,
    this.bookId,
    required this.cfi,
    this.chapter,
    this.page,
    this.label,
    this.createdAt,
    this.bookTitle,
    this.bookSlug,
  });

  final int id;
  final int? bookId;
  final String cfi;
  final String? chapter;
  final int? page;
  final String? label;
  final DateTime? createdAt;
  final String? bookTitle;
  final String? bookSlug;

  factory BookmarkModel.fromJson(Map<String, dynamic> json) {
    final book = json['book'];
    return BookmarkModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      bookId: (json['book_id'] as num?)?.toInt(),
      cfi: json['cfi']?.toString() ?? '',
      chapter: json['chapter']?.toString(),
      page: (json['page'] as num?)?.toInt(),
      label: json['label']?.toString(),
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      bookTitle: book is Map ? book['title']?.toString() : null,
      bookSlug: book is Map ? book['slug']?.toString() : null,
    );
  }
}

class HighlightModel {
  const HighlightModel({
    required this.id,
    this.bookId,
    required this.cfiRange,
    required this.selectedText,
    required this.color,
    this.note,
    this.chapter,
    this.createdAt,
    this.bookTitle,
    this.bookSlug,
  });

  final int id;
  final int? bookId;
  final String cfiRange;
  final String selectedText;
  final String color;
  final String? note;
  final String? chapter;
  final DateTime? createdAt;
  final String? bookTitle;
  final String? bookSlug;

  factory HighlightModel.fromJson(Map<String, dynamic> json) {
    final book = json['book'];
    return HighlightModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      bookId: (json['book_id'] as num?)?.toInt(),
      cfiRange: json['cfi_range']?.toString() ?? '',
      selectedText: json['selected_text']?.toString() ?? '',
      color: json['color']?.toString() ?? 'yellow',
      note: json['note']?.toString(),
      chapter: json['chapter']?.toString(),
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      bookTitle: book is Map ? book['title']?.toString() : null,
      bookSlug: book is Map ? book['slug']?.toString() : null,
    );
  }
}

class NotebookData {
  const NotebookData({this.progress, required this.bookmarks, required this.highlights, this.deleted = false});

  final ReadingProgressData? progress;
  final List<BookmarkModel> bookmarks;
  final List<HighlightModel> highlights;
  final bool deleted;

  factory NotebookData.fromJson(Map<String, dynamic> json) => NotebookData(
        deleted: json['deleted'] == true,
        progress: json['progress'] is Map
            ? ReadingProgressData.fromJson(Map<String, dynamic>.from(json['progress'] as Map))
            : null,
        bookmarks: (json['bookmarks'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => BookmarkModel.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        highlights: (json['highlights'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => HighlightModel.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
      );
}

class DictionaryResult {
  const DictionaryResult({
    required this.found,
    required this.word,
    this.entry,
    this.offline = false,
  });

  final bool found;
  final String word;
  final DictionaryEntry? entry;
  final bool offline;

  factory DictionaryResult.fromJson(Map<String, dynamic> json, {bool offline = false}) =>
      DictionaryResult(
        found: json['found'] == true,
        word: json['word']?.toString() ?? '',
        offline: offline,
        entry: json['entry'] is Map
            ? DictionaryEntry.fromJson(Map<String, dynamic>.from(json['entry'] as Map))
            : null,
      );
}

class DictionaryEntry {
  const DictionaryEntry({
    required this.word,
    this.pronunciation,
    this.partOfSpeech,
    this.meaningBn,
    this.meaningEn,
    this.exampleBn,
  });

  final String word;
  final String? pronunciation;
  final String? partOfSpeech;
  final String? meaningBn;
  final String? meaningEn;
  final String? exampleBn;

  Map<String, dynamic> toJson() => {
        'found': true,
        'word': word,
        'entry': {
          'word': word,
          'pronunciation': pronunciation,
          'part_of_speech': partOfSpeech,
          'meaning_bn': meaningBn,
          'meaning_en': meaningEn,
          'example_bn': exampleBn,
        },
      };

  factory DictionaryEntry.fromJson(Map<String, dynamic> json) => DictionaryEntry(
        word: json['word']?.toString() ?? '',
        pronunciation: json['pronunciation']?.toString(),
        partOfSpeech: json['part_of_speech']?.toString(),
        meaningBn: json['meaning_bn']?.toString(),
        meaningEn: json['meaning_en']?.toString(),
        exampleBn: json['example_bn']?.toString(),
      );
}

class AudioChapter {
  const AudioChapter({
    required this.id,
    required this.chapterNumber,
    required this.title,
    this.titleEn,
    this.durationSeconds,
    required this.hasAudio,
    required this.unlocked,
    this.signedUrl,
  });

  final int id;
  final int chapterNumber;
  final String title;
  final String? titleEn;
  final int? durationSeconds;
  final bool hasAudio;
  final bool unlocked;
  final String? signedUrl;

  String displayTitle(String locale) =>
      locale == 'bn' || (titleEn == null || titleEn!.isEmpty) ? title : titleEn!;

  factory AudioChapter.fromJson(Map<String, dynamic> json) => AudioChapter(
        id: (json['id'] as num?)?.toInt() ?? 0,
        chapterNumber: (json['chapter_number'] as num?)?.toInt() ?? 1,
        title: json['title']?.toString() ?? '',
        titleEn: json['title_en']?.toString(),
        durationSeconds: (json['audio_duration_seconds'] as num?)?.toInt(),
        hasAudio: json['has_audio'] == true,
        unlocked: json['unlocked'] == true,
        signedUrl: json['signed_audio_url']?.toString(),
      );
}

class AudiobookData {
  const AudiobookData({
    required this.bookSlug,
    this.bookType,
    required this.hasAudiobook,
    required this.entitlement,
    required this.chapters,
  });

  final String bookSlug;
  final String? bookType;
  final bool hasAudiobook;
  final String entitlement;
  final List<AudioChapter> chapters;

  factory AudiobookData.fromJson(Map<String, dynamic> json) => AudiobookData(
        bookSlug: json['book_slug']?.toString() ?? '',
        bookType: json['book_type']?.toString(),
        hasAudiobook: json['has_audiobook'] == true,
        entitlement: json['entitlement']?.toString() ?? 'none',
        chapters: (json['chapters'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => AudioChapter.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
      );
}

class AudiobookProgressModel {
  const AudiobookProgressModel({
    this.chapterId,
    this.positionSeconds = 0,
    this.durationSeconds = 0,
    this.playbackRate = 1,
    this.listenedSeconds = 0,
  });

  final int? chapterId;
  final int positionSeconds;
  final int durationSeconds;
  final double playbackRate;
  final int listenedSeconds;

  factory AudiobookProgressModel.fromJson(Map<String, dynamic> json) => AudiobookProgressModel(
        chapterId: (json['chapter_id'] as num?)?.toInt(),
        positionSeconds: (json['position_seconds'] as num?)?.toInt() ?? 0,
        durationSeconds: (json['duration_seconds'] as num?)?.toInt() ?? 0,
        playbackRate: (json['playback_rate'] as num?)?.toDouble() ?? 1,
        listenedSeconds: (json['listened_seconds'] as num?)?.toInt() ?? 0,
      );
}

class OfflineDownloadGrant {
  const OfflineDownloadGrant({
    required this.id,
    required this.bookSlug,
    required this.status,
    this.fileSizeBytes,
  });

  final int id;
  final String bookSlug;
  final String status;
  final int? fileSizeBytes;

  factory OfflineDownloadGrant.fromJson(Map<String, dynamic> json) => OfflineDownloadGrant(
        id: (json['id'] as num?)?.toInt() ?? 0,
        bookSlug: json['book_slug']?.toString() ?? json['slug']?.toString() ?? '',
        status: json['status']?.toString() ?? 'pending',
        fileSizeBytes: (json['file_size_bytes'] as num?)?.toInt(),
      );
}

class OfflineDownloadResponse {
  const OfflineDownloadResponse({
    this.isDrmFree = false,
    this.isWatermarked = false,
    this.downloadUrl,
    this.signedUrl,
    this.grant,
    this.cached = false,
  });

  final bool isDrmFree;
  final bool isWatermarked;
  final String? downloadUrl;
  final String? signedUrl;
  final OfflineDownloadGrant? grant;
  final bool cached;

  String? get url => signedUrl ?? downloadUrl;
  bool get ready => url != null && url!.isNotEmpty;

  factory OfflineDownloadResponse.fromJson(Map<String, dynamic> json) => OfflineDownloadResponse(
        isDrmFree: json['is_drm_free'] == true,
        isWatermarked: json['is_watermarked'] == true,
        downloadUrl: json['download_url']?.toString(),
        signedUrl: json['signed_url']?.toString(),
        cached: json['cached'] == true,
        grant: json['data'] is Map
            ? OfflineDownloadGrant.fromJson(Map<String, dynamic>.from(json['data'] as Map))
            : null,
      );
}
