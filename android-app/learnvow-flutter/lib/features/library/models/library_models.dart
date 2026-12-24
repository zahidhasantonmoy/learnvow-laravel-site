import '../../catalog/models/catalog_models.dart';

class LibraryItem {
  const LibraryItem({
    required this.bookId,
    required this.slug,
    required this.title,
    this.titleEn,
    this.author,
    required this.source,
    this.grantedAt,
    this.expiresAt,
    this.progressPercent = 0,
    this.completed = false,
    this.covers = const CoverSet(),
    this.bookType,
    this.hasAudiobook = false,
    this.isFree = false,
    this.isPublicDomain = false,
    this.isSubscriptionIncluded = false,
  });

  final int bookId;
  final String slug;
  final String title;
  final String? titleEn;
  final String? author;
  final String source;
  final DateTime? grantedAt;
  final DateTime? expiresAt;
  final double progressPercent;
  final bool completed;
  final CoverSet covers;
  final String? bookType;
  final bool hasAudiobook;
  final bool isFree;
  final bool isPublicDomain;
  final bool isSubscriptionIncluded;

  String displayTitle(String locale) =>
      locale == 'bn' || (titleEn == null || titleEn!.isEmpty) ? title : titleEn!;

  bool get isDrmFree => isFree || isPublicDomain;

  factory LibraryItem.fromJson(Map<String, dynamic> json) {
    final progress = json['progress'];
    final rawPercent = json['progress_percent'] ?? (progress is Map ? progress['percent'] : null);
    return LibraryItem(
      bookId: (json['book_id'] as num?)?.toInt() ?? 0,
      slug: json['slug']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      titleEn: json['title_en']?.toString(),
      author: json['author']?.toString(),
      source: json['source']?.toString() ?? 'owned',
      grantedAt: DateTime.tryParse(json['granted_at']?.toString() ?? ''),
      expiresAt: DateTime.tryParse(json['expires_at']?.toString() ?? ''),
      progressPercent: (rawPercent as num?)?.toDouble() ?? 0,
      completed: json['completed'] == true,
      covers: CoverSet.fromJson(json['covers']),
      bookType: json['book_type']?.toString(),
      hasAudiobook: json['has_audiobook'] == true,
      isFree: json['is_free'] == true,
      isPublicDomain: json['is_public_domain'] == true,
      isSubscriptionIncluded: json['is_subscription_included'] == true,
    );
  }
}

class LibraryPage {
  const LibraryPage({required this.items, this.currentPage = 1, this.lastPage = 1, this.total = 0});

  final List<LibraryItem> items;
  final int currentPage;
  final int lastPage;
  final int total;

  bool get hasMore => currentPage < lastPage;
}
