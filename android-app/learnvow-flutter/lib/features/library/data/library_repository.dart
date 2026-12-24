import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../models/library_models.dart';

final libraryRepositoryProvider = Provider<LibraryRepository>(
  (ref) => LibraryRepository(ref.watch(apiClientProvider)),
);

class LibraryRepository {
  LibraryRepository(this._api);

  final ApiClient _api;

  Future<LibraryPage> fetch({String tab = 'all', int page = 1, int perPage = 12}) async {
    final response = await _api.get(
      '/me/library',
      query: {'tab': tab, 'page': page, 'per_page': perPage},
    );
    final map = asMap(response.data);
    final meta = asMap(map['meta']);
    return LibraryPage(
      items: asMapList(map['data']).map(LibraryItem.fromJson).toList(),
      currentPage: (meta['current_page'] as num?)?.toInt() ?? page,
      lastPage: (meta['last_page'] as num?)?.toInt() ?? page,
      total: (meta['total'] as num?)?.toInt() ?? 0,
    );
  }
}
