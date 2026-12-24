import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:share_plus/share_plus.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../models/account_models.dart';

final accountRepositoryProvider = Provider<AccountRepository>(
  (ref) => AccountRepository(ref.watch(apiClientProvider)),
);

class AccountRepository {
  AccountRepository(this._api);

  final ApiClient _api;

  Future<DeviceListData> devices() async {
    final response = await _api.get('/me/devices');
    return DeviceListData.fromJson(asMap(response.data));
  }

  Future<void> revokeDevice(int id) async {
    await _api.delete('/me/devices/$id');
  }

  Future<List<SupportTicketModel>> tickets() async {
    final response = await _api.get('/support/tickets');
    final map = asMap(response.data);
    return asMapList(map['data']).map(SupportTicketModel.fromJson).toList();
  }

  Future<SupportTicketModel> ticket(int id) async {
    final response = await _api.get('/support/tickets/$id');
    final map = asMap(response.data);
    return SupportTicketModel.fromJson(map['data'] is Map ? asMap(map['data']) : map);
  }

  Future<void> createTicket({required String subject, required String message}) async {
    await _api.post('/support/tickets', data: {
      'subject': subject.trim(),
      'message': message.trim(),
    });
  }

  Future<void> replyTicket(int id, String body) async {
    await _api.post('/support/tickets/$id/reply', data: {'body': body.trim()});
  }

  Future<void> reportBook({
    required String bookSlug,
    required String reason,
    required String details,
    String? evidenceUrl,
  }) async {
    await _api.post('/reports', data: {
      'book_slug': bookSlug,
      'reason': reason,
      'details': details.trim(),
      if (evidenceUrl != null && evidenceUrl.trim().isNotEmpty) 'evidence_url': evidenceUrl.trim(),
    });
  }

  Future<AuthorApplicationData> authorApplication() async {
    final response = await _api.get('/author/application');
    return AuthorApplicationData.fromJson(asMap(response.data));
  }

  Future<Map<String, dynamic>> authorDashboard() async {
    final response = await _api.get('/author/dashboard');
    return asMap(response.data);
  }

  Future<List<Map<String, dynamic>>> authorBooks() async {
    final response = await _api.get('/author/books');
    return asMapList(asMap(response.data)['data']);
  }

  Future<Map<String, dynamic>> authorEarnings() async {
    final response = await _api.get('/author/earnings');
    return asMap(response.data);
  }

  Future<Map<String, dynamic>> authorReadingShares({String? month}) async {
    final response = await _api.get(
      '/author/reading-shares',
      query: {if (month != null) 'month': month},
    );
    return asMap(response.data);
  }

  Future<Map<String, dynamic>> authorPayouts() async {
    final response = await _api.get('/author/payouts');
    return asMap(response.data);
  }

  Future<void> requestPayout({required int amountPoisha, String? notes}) async {
    await _api.post('/author/payouts', data: {
      'amount_poisha': amountPoisha,
      if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
    });
  }

  Future<void> updateProfile({required String name, String? country}) async {
    await _api.patch('/me', data: {
      'name': name.trim(),
      if (country != null && country.trim().isNotEmpty) 'country': country.trim().toUpperCase(),
    });
  }

  Future<void> shareInvoice(int orderId) async {
    final bytes = await _api.downloadBytes('/orders/$orderId/invoice');
    final file = XFile.fromData(
      Uint8List.fromList(bytes.data ?? const []),
      mimeType: 'application/pdf',
      name: 'learnvow-invoice-$orderId.pdf',
    );
    await SharePlus.instance.share(ShareParams(files: [file], text: 'LearnVow invoice #$orderId'));
  }

  /// Monthly payout statement PDF for an author payout.
  Future<void> shareAuthorPayoutStatement(int payoutId) async {
    final bytes = await _api.downloadBytes('/author/payouts/$payoutId/statement');
    final file = XFile.fromData(
      Uint8List.fromList(bytes.data ?? const []),
      mimeType: 'application/pdf',
      name: 'learnvow-payout-statement-$payoutId.pdf',
    );
    await SharePlus.instance.share(ShareParams(files: [file], text: 'LearnVow payout statement #$payoutId'));
  }
}

Future<void> shareLink(String url, {String? text}) async {
  await SharePlus.instance.share(ShareParams(text: text == null ? url : '$text\n$url'));
}

String describeApiError(ApiException error, {required String fallback, required String deviceLimit, required String network}) {
  if (error.isDeviceLimit) return deviceLimit;
  if (error.isNetwork) return network;
  if (error.message.trim().isNotEmpty) return error.message;
  return fallback;
}

String jsonPretty(Map<String, dynamic> map) => const JsonEncoder.withIndent('  ').convert(map);

List<Map<String, dynamic>> parseList(dynamic raw) => asMapList(raw);
