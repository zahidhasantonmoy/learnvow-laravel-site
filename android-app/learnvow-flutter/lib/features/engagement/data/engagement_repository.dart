import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../account/models/account_models.dart';

final engagementRepositoryProvider = Provider<EngagementRepository>(
  (ref) => EngagementRepository(ref.watch(apiClientProvider)),
);

class EngagementRepository {
  EngagementRepository(this._api);

  final ApiClient _api;

  Future<List<CollectionModel>> collections() async {
    final response = await _api.get('/collections');
    return asMapList(asMap(response.data)['data']).map(CollectionModel.fromJson).toList();
  }

  Future<CollectionModel?> collection(int id) async {
    final all = await collections();
    for (final collection in all) {
      if (collection.id == id) return collection;
    }
    return null;
  }

  Future<CollectionModel> createCollection({
    required String name,
    String? description,
    bool isPublic = false,
  }) async {
    final response = await _api.post('/collections', data: {
      'name': name.trim(),
      if (description != null && description.trim().isNotEmpty) 'description': description.trim(),
      'is_public': isPublic,
    });
    return CollectionModel.fromJson(asMap(asMap(response.data)['data']));
  }

  Future<CollectionModel> updateCollection(
    int id, {
    required String name,
    String? description,
    bool isPublic = false,
  }) async {
    final response = await _api.patch('/collections/$id', data: {
      'name': name.trim(),
      'description': description?.trim(),
      'is_public': isPublic,
    });
    return CollectionModel.fromJson(asMap(asMap(response.data)['data']));
  }

  Future<void> deleteCollection(int id) async {
    await _api.delete('/collections/$id');
  }

  Future<void> addBookToCollection(int collectionId, int bookId) async {
    await _api.post('/collections/$collectionId/books', data: {'book_id': bookId});
  }

  Future<void> removeBookFromCollection(int collectionId, int bookId) async {
    await _api.delete('/collections/$collectionId/books/$bookId');
  }

  Future<void> reorderCollection(int collectionId, List<int> bookIds) async {
    await _api.patch('/collections/$collectionId/reorder', data: {'book_ids': bookIds});
  }

  Future<ReadingStatsData> readingStats() async {
    final response = await _api.get('/reading-stats');
    return ReadingStatsData.fromJson(asMap(response.data));
  }

  Future<void> updateGoal({
    required int dailyMinutes,
    required int weeklyBooks,
    required int yearlyBooks,
  }) async {
    await _api.put('/reading-goals', data: {
      'daily_minutes_target': dailyMinutes,
      'weekly_books_target': weeklyBooks,
      'yearly_books_target': yearlyBooks,
    });
  }

  Future<List<VocabularyEntryModel>> vocabulary() async {
    final response = await _api.get('/vocabulary');
    return asMapList(asMap(response.data)['data']).map(VocabularyEntryModel.fromJson).toList();
  }

  Future<void> addVocabulary({
    required String word,
    String? bookSlug,
    String? meaningBn,
    String? meaningEn,
    String? contextSentence,
  }) async {
    await _api.post('/vocabulary', data: {
      'word': word.trim(),
      if (bookSlug != null && bookSlug.isNotEmpty) 'book_slug': bookSlug,
      if (meaningBn != null && meaningBn.isNotEmpty) 'meaning_bn': meaningBn,
      if (meaningEn != null && meaningEn.isNotEmpty) 'meaning_en': meaningEn,
      if (contextSentence != null && contextSentence.isNotEmpty) 'context_sentence': contextSentence,
    });
  }

  Future<void> deleteVocabulary(int id) async {
    await _api.delete('/vocabulary/$id');
  }

  Future<List<VocabularyEntryModel>> quizFlashcards() async {
    final response = await _api.get('/vocabulary/quiz');
    return asMapList(asMap(response.data)['data']).map(VocabularyEntryModel.fromJson).toList();
  }

  Future<void> reviewFlashcard(int id, {required bool known}) async {
    await _api.post('/vocabulary/$id/review', data: {'known': known});
  }

  Future<NotificationInbox> notifications() async {
    final response = await _api.get('/notifications');
    return NotificationInbox.fromJson(asMap(response.data));
  }

  Future<void> markNotificationRead(String id) async {
    await _api.post('/notifications/$id/read');
  }

  Future<void> markAllNotificationsRead() async {
    await _api.post('/notifications/read-all');
  }

  /// Authors this reader follows. Follow/unfollow already exists on the author
  /// profile; without this the reader could never see or manage the list.
  Future<List<Map<String, dynamic>>> following() async {
    final response = await _api.get('/me/following');
    final raw = response.data;
    return asMapList(raw is Map ? asMap(raw)['data'] : raw);
  }

  Future<ReferralData> referrals() async {
    final response = await _api.get('/referrals');
    return ReferralData.fromJson(asMap(response.data));
  }

  Future<List<ClubModel>> clubs() async {
    final response = await _api.get('/clubs');
    return asMapList(asMap(response.data)['data']).map(ClubModel.fromJson).toList();
  }

  Future<ClubDetailData> club(String slug) async {
    final response = await _api.get('/clubs/$slug');
    return ClubDetailData.fromJson(asMap(response.data));
  }

  Future<void> createClub({required String name, String? description, int? bookId}) async {
    await _api.post('/clubs', data: {
      'name': name.trim(),
      if (description != null && description.trim().isNotEmpty) 'description': description.trim(),
      if (bookId != null) 'book_id': bookId,
    });
  }

  Future<void> joinClub(String slug) async {
    await _api.post('/clubs/$slug/join');
  }

  Future<void> leaveClub(String slug) async {
    await _api.delete('/clubs/$slug/leave');
  }

  Future<void> postToClub(String slug, String body) async {
    await _api.post('/clubs/$slug/posts', data: {'body': body.trim()});
  }

  Future<Map<String, dynamic>> createQuoteCard(int highlightId) async {
    final response = await _api.post('/highlights/$highlightId/quote-card');
    return asMap(response.data);
  }
}
