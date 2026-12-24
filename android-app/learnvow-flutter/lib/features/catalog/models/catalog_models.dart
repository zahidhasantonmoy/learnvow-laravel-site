class CoverSet {
  const CoverSet({this.thumb, this.card, this.detail});

  final String? thumb;
  final String? card;
  final String? detail;

  String? get best => card ?? detail ?? thumb;

  factory CoverSet.fromJson(dynamic value) {
    if (value is Map) {
      return CoverSet(
        thumb: value['thumb']?.toString(),
        card: value['card']?.toString(),
        detail: value['detail']?.toString(),
      );
    }
    return const CoverSet();
  }
}

class AuthorSummary {
  const AuthorSummary({
    this.id = 0,
    required this.penName,
    this.penNameEn,
    required this.slug,
    this.bio,
    this.bioEn,
    this.websiteUrl,
    this.followersCount,
    this.books = const [],
  });

  final int id;
  final String penName;
  final String? penNameEn;
  final String slug;
  final String? bio;
  final String? bioEn;
  final String? websiteUrl;
  final int? followersCount;
  final List<BookSummary> books;

  String displayName(String locale) =>
      locale == 'bn' || (penNameEn == null || penNameEn!.isEmpty) ? penName : penNameEn!;

  factory AuthorSummary.fromJson(Map<String, dynamic> json, {bool parseBooks = false}) =>
      AuthorSummary(
        id: (json['id'] as num?)?.toInt() ?? 0,
        penName: json['pen_name']?.toString() ?? '',
        penNameEn: json['pen_name_en']?.toString(),
        slug: json['slug']?.toString() ?? '',
        bio: json['bio']?.toString(),
        bioEn: json['bio_en']?.toString(),
        websiteUrl: json['website_url']?.toString(),
        followersCount: (json['followers_count'] as num?)?.toInt(),
        books: parseBooks
            ? (json['books'] as List? ?? const [])
                .whereType<Map>()
                .map((e) => BookSummary.fromJson(Map<String, dynamic>.from(e)))
                .toList()
            : const [],
      );
}

class CategoryModel {
  const CategoryModel({
    required this.id,
    required this.name,
    this.nameEn,
    required this.slug,
    this.description,
    this.descriptionEn,
    this.publishedBooksCount = 0,
  });

  final int id;
  final String name;
  final String? nameEn;
  final String slug;
  final String? description;
  final String? descriptionEn;
  final int publishedBooksCount;

  String displayName(String locale) =>
      locale == 'bn' || (nameEn == null || nameEn!.isEmpty) ? name : nameEn!;

  factory CategoryModel.fromJson(Map<String, dynamic> json) => CategoryModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        name: json['name']?.toString() ?? '',
        nameEn: json['name_en']?.toString(),
        slug: json['slug']?.toString() ?? '',
        description: json['description']?.toString(),
        descriptionEn: json['description_en']?.toString(),
        publishedBooksCount: (json['published_books_count'] as num?)?.toInt() ?? 0,
      );
}

class BookSummary {
  const BookSummary({
    required this.id,
    required this.title,
    this.titleEn,
    required this.slug,
    this.language,
    required this.pricePoisha,
    required this.isFree,
    required this.isPublicDomain,
    required this.isSubscriptionIncluded,
    required this.hasAudiobook,
    this.pageCount,
    this.publishedYear,
    this.ratingAvg,
    this.ratingCount = 0,
    this.readsCount = 0,
    this.covers = const CoverSet(),
    this.author,
    this.category,
  });

  final int id;
  final String title;
  final String? titleEn;
  final String slug;
  final String? language;
  final int pricePoisha;
  final bool isFree;
  final bool isPublicDomain;
  final bool isSubscriptionIncluded;
  final bool hasAudiobook;
  final int? pageCount;
  final int? publishedYear;
  final double? ratingAvg;
  final int ratingCount;
  final int readsCount;
  final CoverSet covers;
  final AuthorSummary? author;
  final CategoryModel? category;

  bool get isDrmFree => isFree || isPublicDomain;

  String displayTitle(String locale) =>
      locale == 'bn' || (titleEn == null || titleEn!.isEmpty) ? title : titleEn!;

  factory BookSummary.fromJson(Map<String, dynamic> json) {
    final authorMap = json['author'];
    final categoryMap = json['category'];
    return BookSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: json['title']?.toString() ?? '',
      titleEn: json['title_en']?.toString(),
      slug: json['slug']?.toString() ?? '',
      language: json['language']?.toString(),
      pricePoisha: (json['price_bdt'] as num?)?.toInt() ?? 0,
      isFree: json['is_free'] == true,
      isPublicDomain: json['is_public_domain'] == true,
      isSubscriptionIncluded: json['is_subscription_included'] == true,
      hasAudiobook: json['has_audiobook'] == true,
      pageCount: (json['page_count'] as num?)?.toInt(),
      publishedYear: (json['published_year'] as num?)?.toInt(),
      ratingAvg: (json['rating_avg'] as num?)?.toDouble(),
      ratingCount: (json['rating_count'] as num?)?.toInt() ?? 0,
      readsCount: (json['reads_count'] as num?)?.toInt() ?? 0,
      covers: CoverSet.fromJson(json['covers']),
      author: authorMap is Map
          ? AuthorSummary.fromJson(Map<String, dynamic>.from(authorMap))
          : null,
      category: categoryMap is Map
          ? CategoryModel.fromJson(Map<String, dynamic>.from(categoryMap))
          : null,
    );
  }
}

class BookCta {
  const BookCta({
    required this.mode,
    this.primaryAction,
    this.showBuy = false,
    this.showGift = false,
    this.showPremium = false,
    this.canRead = false,
    this.isDrmFree = false,
    this.showRegisterPrompt = false,
    this.entitlement,
  });

  final String mode;
  final String? primaryAction;
  final bool showBuy;
  final bool showGift;
  final bool showPremium;
  final bool canRead;
  final bool isDrmFree;
  final bool showRegisterPrompt;
  final String? entitlement;

  bool get sampleAvailable => mode == 'guest' || mode == 'needs_purchase';

  factory BookCta.fromJson(dynamic value) {
    if (value is! Map) return const BookCta(mode: 'guest');
    return BookCta(
      mode: value['mode']?.toString() ?? 'guest',
      primaryAction: value['primary_action']?.toString(),
      showBuy: value['show_buy'] == true,
      showGift: value['show_gift'] == true,
      showPremium: value['show_premium_cta'] == true,
      canRead: value['can_read'] == true,
      isDrmFree: value['is_drm_free'] == true,
      showRegisterPrompt: value['show_register_prompt'] == true,
      entitlement: value['entitlement']?.toString(),
    );
  }
}

class ReviewModel {
  const ReviewModel({
    required this.id,
    required this.rating,
    this.title,
    this.body,
    this.authorName,
    this.createdAt,
    this.authorReply,
  });

  final int id;
  final int rating;
  final String? title;
  final String? body;
  final String? authorName;
  final DateTime? createdAt;
  final String? authorReply;

  factory ReviewModel.fromJson(Map<String, dynamic> json) => ReviewModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        rating: (json['rating'] as num?)?.toInt() ?? 0,
        title: json['title']?.toString(),
        body: json['body']?.toString(),
        authorName: (json['user'] is Map ? (json['user'] as Map)['name'] : json['reviewer_name'])?.toString(),
        createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
        authorReply: json['author_reply']?.toString(),
      );
}

class BookDetail {
  const BookDetail({
    required this.summary,
    this.subtitle,
    this.description,
    this.descriptionEn,
    this.isbn,
    this.samplePercent,
    this.sampleExcerpt,
    this.publishedAt,
    this.printBdPod = false,
    this.printIntlPod = false,
    this.printPdf = false,
    this.reviews = const [],
    required this.cta,
  });

  final BookSummary summary;
  final String? subtitle;
  final String? description;
  final String? descriptionEn;
  final String? isbn;
  final int? samplePercent;
  final String? sampleExcerpt;
  final DateTime? publishedAt;
  final bool printBdPod;
  final bool printIntlPod;
  final bool printPdf;
  final List<ReviewModel> reviews;
  final BookCta cta;

  String get slug => summary.slug;
  String displayTitle(String locale) => summary.displayTitle(locale);
  String displayDescription(String locale) =>
      locale == 'bn' ? (description ?? descriptionEn ?? '') : (descriptionEn ?? description ?? '');

  factory BookDetail.fromJson(Map<String, dynamic> json) {
    final print = json['print_options'];
    return BookDetail(
      summary: BookSummary.fromJson(json),
      subtitle: json['subtitle']?.toString(),
      description: json['description']?.toString(),
      descriptionEn: json['description_en']?.toString(),
      isbn: json['isbn']?.toString(),
      samplePercent: (json['sample_percent'] as num?)?.toInt(),
      sampleExcerpt: json['sample_excerpt']?.toString(),
      publishedAt: DateTime.tryParse(json['published_at']?.toString() ?? ''),
      printBdPod: print is Map && print['bd_pod'] == true,
      printIntlPod: print is Map && print['intl_pod'] == true,
      printPdf: print is Map && print['print_pdf'] == true,
      reviews: (json['reviews'] as List? ?? const [])
          .whereType<Map>()
          .map((e) => ReviewModel.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      cta: BookCta.fromJson(json['cta']),
    );
  }
}

class PagedResult<T> {
  const PagedResult({
    required this.items,
    this.currentPage = 1,
    this.lastPage = 1,
    this.total = 0,
    this.didYouMean,
  });

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int total;
  final String? didYouMean;

  bool get hasMore => currentPage < lastPage;
}

class SeriesDetail {
  const SeriesDetail({required this.name, required this.slug, required this.books});

  final String name;
  final String slug;
  final List<BookSummary> books;

  factory SeriesDetail.fromJson(Map<String, dynamic> json) => SeriesDetail(
        name: json['series_name']?.toString() ?? '',
        slug: json['series_slug']?.toString() ?? '',
        books: (json['books'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => BookSummary.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
      );
}

class HomeRails {
  const HomeRails({
    required this.categories,
    required this.free,
    required this.premium,
    required this.newest,
    required this.popular,
  });

  final List<CategoryModel> categories;
  final List<BookSummary> free;
  final List<BookSummary> premium;
  final List<BookSummary> newest;
  final List<BookSummary> popular;
}
