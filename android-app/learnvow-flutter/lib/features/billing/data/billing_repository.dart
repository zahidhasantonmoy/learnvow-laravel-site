import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../models/billing_models.dart';

final billingRepositoryProvider = Provider<BillingRepository>(
  (ref) => BillingRepository(ref.watch(apiClientProvider)),
);

class BillingRepository {
  BillingRepository(this._api);

  final ApiClient _api;

  Future<WalletData> wallet() async {
    final response = await _api.get('/wallet');
    return WalletData.fromJson(asMap(response.data));
  }

  Future<Map<String, dynamic>> walletTopup({
    required int amountPoisha,
    required String provider,
    required String trxId,
    String? senderNumber,
  }) async {
    final response = await _api.post('/wallet/topup', data: {
      'amount_poisha': amountPoisha,
      'provider': provider,
      'trx_id': trxId.trim(),
      if (senderNumber != null && senderNumber.trim().isNotEmpty) 'sender_number': senderNumber.trim(),
    });
    return asMap(response.data);
  }

  Future<OrderCreationResult> createOrder({
    required String type,
    String? bookSlug,
    String? couponCode,
    String? recipientContact,
    String? giftMessage,
    int? amountPoisha,
    String paymentMethod = 'manual',
  }) async {
    final response = await _api.post('/orders', data: {
      'type': type,
      if (bookSlug != null) 'book_slug': bookSlug,
      if (couponCode != null && couponCode.trim().isNotEmpty) 'coupon_code': couponCode.trim(),
      if (recipientContact != null) 'recipient_contact': recipientContact,
      if (giftMessage != null) 'gift_message': giftMessage,
      if (amountPoisha != null) 'amount_poisha': amountPoisha,
      'payment_method': paymentMethod,
    });
    final map = asMap(response.data);
    return OrderCreationResult(
      order: OrderModel.fromJson(asMap(map['data'])),
      accounts: ManualAccount.parseAccounts(map['manual_accounts']),
      raw: map,
    );
  }

  Future<PaymentModel> submitManualPayment({
    required int orderId,
    required String provider,
    required String trxId,
    required int amountPoisha,
    String? senderNumber,
  }) async {
    final response = await _api.post('/payments/manual', data: {
      'order_id': orderId,
      'provider': provider,
      'trx_id': trxId.trim(),
      'amount_poisha': amountPoisha,
      if (senderNumber != null && senderNumber.trim().isNotEmpty) 'sender_number': senderNumber.trim(),
    });
    return PaymentModel.fromJson(asMap(asMap(response.data)['data']));
  }

  Future<PaymentModel> fixTrx({
    required int orderId,
    required String provider,
    required String trxId,
    required int amountPoisha,
    String? senderNumber,
  }) async {
    final response = await _api.post('/orders/$orderId/fix-trx', data: {
      'provider': provider,
      'trx_id': trxId.trim(),
      'amount_poisha': amountPoisha,
      if (senderNumber != null && senderNumber.trim().isNotEmpty) 'sender_number': senderNumber.trim(),
    });
    return PaymentModel.fromJson(asMap(asMap(response.data)['data']));
  }

  Future<int> payWithWallet(int orderId) async {
    final response = await _api.post('/orders/$orderId/pay-wallet');
    return (asMap(response.data)['balance_poisha'] as num?)?.toInt() ??
        ((asMap(response.data)['data'] is Map
                ? (asMap(response.data)['data'] as Map)['balance_poisha']
                : null) as num?)
            ?.toInt() ??
        0;
  }

  Future<CouponPreview> validateCoupon({required String bookSlug, required String code}) async {
    final response = await _api.post('/coupons/validate', data: {
      'book_slug': bookSlug,
      'coupon_code': code.trim(),
    });
    return CouponPreview.fromJson(asMap(response.data));
  }

  Future<List<OrderModel>> orders() async {
    final response = await _api.get('/orders');
    return asMapList(asMap(response.data)['data']).map(OrderModel.fromJson).toList();
  }

  Future<OrderModel> order(int id) async {
    final response = await _api.get('/orders/$id');
    final map = asMap(response.data);
    return OrderModel.fromJson(map['data'] is Map ? asMap(map['data']) : map);
  }

  Future<List<int>> invoiceBytes(int orderId) async {
    final response = await _api.downloadBytes('/orders/$orderId/invoice');
    return response.data ?? const [];
  }

  Future<SubscriptionStatusData> subscriptionStatus() async {
    final response = await _api.get('/subscriptions');
    return SubscriptionStatusData.fromJson(asMap(response.data));
  }

  Future<Map<String, dynamic>> createSubscription({
    required String action,
    bool autoRenewFromWallet = false,
    String paymentMethod = 'manual',
  }) async {
    final response = await _api.post('/subscriptions', data: {
      'action': action,
      'auto_renew_from_wallet': autoRenewFromWallet,
      'payment_method': paymentMethod,
    });
    return asMap(response.data);
  }

  Future<void> toggleAutoRenew(bool enabled) async {
    await _api.patch('/subscriptions/auto-renew', data: {'auto_renew_from_wallet': enabled});
  }

  Future<void> cancelSubscription({String? reason}) async {
    await _api.post('/subscriptions/cancel', data: {
      if (reason != null && reason.trim().isNotEmpty) 'reason': reason.trim(),
    });
  }

  Future<OrderCreationResult> giftBook({
    required String slug,
    required String recipientContact,
    String? message,
    String paymentMethod = 'manual',
  }) async {
    final response = await _api.post('/books/$slug/gift', data: {
      'recipient_contact': recipientContact,
      if (message != null && message.trim().isNotEmpty) 'message': message.trim(),
      'payment_method': paymentMethod,
    });
    final map = asMap(response.data);
    return OrderCreationResult(
      order: OrderModel.fromJson(asMap(map['data'])),
      accounts: ManualAccount.parseAccounts(map['manual_accounts']),
      raw: map,
    );
  }

  Future<GiftHistoryData> giftHistory() async {
    final response = await _api.get('/gifts');
    return GiftHistoryData.fromJson(asMap(response.data));
  }

  Future<void> redeemGift(String code) async {
    await _api.post('/gifts/redeem', data: {'code': code.trim()});
  }

  Future<List<PrintOrderModel>> printOrders() async {
    final response = await _api.get('/print-orders');
    return asMapList(asMap(response.data)['data']).map(PrintOrderModel.fromJson).toList();
  }

  Future<Map<String, dynamic>> createPodOrder({
    required String slug,
    required int quantity,
    required String name,
    required String phone,
    required String address,
    required String city,
    required String paymentMethod,
    String? provider,
    String? trxId,
    String? senderNumber,
  }) async {
    final response = await _api.post('/books/$slug/print-order', data: {
      'quantity': quantity,
      'shipping_name': name,
      'shipping_phone': phone,
      'shipping_address': address,
      'shipping_city': city,
      'payment_method': paymentMethod,
      if (provider != null) 'provider': provider,
      if (trxId != null) 'trx_id': trxId.trim(),
      if (senderNumber != null && senderNumber.isNotEmpty) 'sender_number': senderNumber,
    });
    return asMap(response.data);
  }

  Future<Map<String, dynamic>> createPrintPdfOrder({
    required String slug,
    required String paymentMethod,
    String? provider,
    String? trxId,
    String? senderNumber,
  }) async {
    final response = await _api.post('/books/$slug/print-pdf', data: {
      'payment_method': paymentMethod,
      if (provider != null) 'provider': provider,
      if (trxId != null) 'trx_id': trxId.trim(),
      if (senderNumber != null && senderNumber.isNotEmpty) 'sender_number': senderNumber,
    });
    return asMap(response.data);
  }

  Future<List<int>> downloadPrintPdf(int pdfDownloadId) async {
    final response = await _api.downloadBytes('/print-pdfs/$pdfDownloadId/download');
    return response.data ?? const [];
  }
}
