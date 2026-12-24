import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../models/catalog_models.dart';

final catalogRepositoryProvider = Provider<CatalogRepository>(
  (ref) => CatalogRepository(ref.watch(apiClientProvider)),
);

class CatalogRepository {
  CatalogRepository(this._api);

  final ApiClient _api;

  Future<HomeRails> homeRails() async {
    final results = await Future.wait([
      _api.get('/categories'),
      _api.get('/books', query: {'filter': 'free', 'sort': 'rating', 'per_page': 12}),
      _api.get('/books', query: {'filter': 'subscription', 'sort': 'popularity', 'per_page': 12}),
      _api.get('/books', query: {'sort': 'newest', 'per_page': 12}),
      _api.get('/books', query: {'sort': 'popularity', 'per_page': 12}),
    ]);

    final categories = asMapList(results[0].data is Map ? asMap(results[0].data)['data'] : results[0].data)
        .map(CategoryModel.fromJson)
        .toList();

    return HomeRails(
      categories: categories,
      free: _parseBooks(results[1].data).items,
      premium: _parseBooks(results[2].data).items,
      newest: _parseBooks(results[3].data).items,
      popular: _parseBooks(results[4].data).items,
    );
  }

  Future<PagedResult<BookSummary>> browse({
    String? query,
    String? category,
    String? filter,
    String sort = 'popularity',
    int page = 1,
    int perPage = 12,
  }) async {
    final response = await _api.get(
      '/books',
      query: {
        if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
        if (category != null && category.isNotEmpty) 'category': category,
        if (filter != null && filter.isNotEmpty) 'filter': filter,
        'sort': sort,
        'page': page,
        'per_page': perPage,
      },
    );
    return _parseBooks(response.data);
  }

  Future<PagedResult<BookSummary>> search({
    required String query,
    String? category,
    String? filter,
    String sort = 'popularity',
    int page = 1,
    int perPage = 12,
  }) async {
    final response = await _api.get(
      '/search',
      query: {
        'q': query.trim(),
        if (category != null && category.isNotEmpty) 'category': category,
        if (filter != null && filter.isNotEmpty) 'filter': filter,
        'sort': sort,
        'page': page,
        'per_page': perPage,
      },
    );
    return _parseBooks(response.data);
  }

  PagedResult<BookSummary> _parseBooks(dynamic raw) {
    final map = asMap(raw);
    final items = asMapList(map['data']).map(BookSummary.fromJson).toList();
    final meta = asMap(map['meta']);
    return PagedResult(
      items: items,
      currentPage: (meta['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (meta['last_page'] as num?)?.toInt() ?? 1,
      total: (meta['total'] as num?)?.toInt() ?? items.length,
      didYouMean: meta['did_you_mean']?.toString(),
    );
  }

  Future<List<CategoryModel>> categories() async {
    final response = await _api.get('/categories');
    final raw = response.data;
    final list = raw is Map ? asMap(raw)['data'] : raw;
    return asMapList(list).map(CategoryModel.fromJson).toList();
  }

  Future<BookDetail> book(String slug) async {
    final response = await _api.get('/books/$slug');
    final map = asMap(response.data);
    final payload = map['data'] is Map ? asMap(map['data']) : map;
    return BookDetail.fromJson(payload);
  }

  Future<AuthorSummary> author(String slug) async {
    final response = await _api.get('/authors/$slug');
    final map = asMap(response.data);
    final payload = map['data'] is Map ? asMap(map['data']) : map;
    return AuthorSummary.fromJson(payload, parseBooks: true);
  }

  Future<SeriesDetail> series(String slug) async {
    final response = await _api.get('/series/$slug');
    return SeriesDetail.fromJson(asMap(response.data));
  }

  Future<bool> toggleWishlist(String slug) async {
    final response = await _api.post('/wishlist/toggle', data: {'book_slug': slug});
    return asMap(response.data)['wishlisted'] == true;
  }

  Future<List<BookSummary>> wishlist() async {
    final response = await _api.get('/wishlist');
    final items = asMapList(asMap(response.data)['data']);
    return items
        .map((e) => e['book'])
        .whereType<Map>()
        .map((e) => BookSummary.fromJson(Map<String, dynamic>.from(e)))
        .toList();
  }

  Future<void> submitReview({
    required String slug,
    required int rating,
    String? title,
    String? body,
  }) async {
    await _api.post('/books/$slug/reviews', data: {
      'rating': rating,
      if (title != null && title.trim().isNotEmpty) 'title': title.trim(),
      if (body != null && body.trim().isNotEmpty) 'body': body.trim(),
    });
  }

  /// Personalised recommendations for the signed-in reader.
  /// Requires auth, so callers must guard on [isLoggedInProvider].
  Future<List<BookSummary>> forYou({int limit = 10}) async {
    final response = await _api.get('/for-you', query: {'limit': limit});
    return _parseBooks(response.data).items;
  }

  Future<bool> toggleFollow(String authorSlug) async {
    final response = await _api.post('/authors/$authorSlug/follow');
    return asMap(response.data)['following'] == true;
  }
}
