class ManualAccount {
  const ManualAccount({
    required this.provider,
    required this.label,
    this.labelBn,
    required this.number,
  });

  final String provider;
  final String label;
  final String? labelBn;
  final String number;

  String displayLabel(String locale) => locale == 'bn' ? (labelBn ?? label) : label;

  static Map<String, ManualAccount> parseAccounts(dynamic raw) {
    final result = <String, ManualAccount>{};
    if (raw is Map) {
      for (final entry in raw.entries) {
        final value = entry.value;
        if (value is Map) {
          result[entry.key.toString()] = ManualAccount(
            provider: entry.key.toString(),
            label: value['label']?.toString() ?? entry.key.toString(),
            labelBn: value['label_bn']?.toString(),
            number: value['number']?.toString() ?? '',
          );
        }
      }
    }
    return result;
  }
}

class PaymentModel {
  const PaymentModel({
    required this.id,
    this.provider,
    this.trxId,
    required this.amountPoisha,
    required this.status,
    this.method,
    this.createdAt,
    this.rejectionReason,
  });

  final int id;
  final String? provider;
  final String? trxId;
  final int amountPoisha;
  final String status;
  final String? method;
  final DateTime? createdAt;
  final String? rejectionReason;

  factory PaymentModel.fromJson(Map<String, dynamic> json) => PaymentModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        provider: json['provider']?.toString(),
        trxId: json['trx_id']?.toString(),
        amountPoisha: (json['amount_poisha'] as num?)?.toInt() ?? 0,
        status: json['status']?.toString() ?? 'pending',
        method: json['method']?.toString(),
        createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
        rejectionReason: json['rejection_reason']?.toString() ?? json['admin_note']?.toString(),
      );
}

class OrderItemModel {
  const OrderItemModel({
    required this.id,
    this.bookId,
    required this.itemType,
    required this.title,
    required this.quantity,
    required this.unitPricePoisha,
    required this.grossPoisha,
    this.bookSlug,
  });

  final int id;
  final int? bookId;
  final String itemType;
  final String title;
  final int quantity;
  final int unitPricePoisha;
  final int grossPoisha;
  final String? bookSlug;

  factory OrderItemModel.fromJson(Map<String, dynamic> json) {
    final book = json['book'];
    return OrderItemModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      bookId: (json['book_id'] as num?)?.toInt(),
      itemType: json['item_type']?.toString() ?? 'ebook',
      title: json['title_snapshot']?.toString() ?? (book is Map ? book['title']?.toString() ?? '' : ''),
      quantity: (json['quantity'] as num?)?.toInt() ?? 1,
      unitPricePoisha: (json['unit_price_poisha'] as num?)?.toInt() ?? 0,
      grossPoisha: (json['gross_poisha'] as num?)?.toInt() ?? 0,
      bookSlug: book is Map ? book['slug']?.toString() : null,
    );
  }
}

class OrderModel {
  const OrderModel({
    required this.id,
    required this.orderNumber,
    required this.type,
    required this.status,
    required this.subtotalPoisha,
    required this.discountPoisha,
    required this.feePoisha,
    required this.totalPoisha,
    this.recipientContact,
    this.giftMessage,
    this.paidAt,
    this.createdAt,
    this.items = const [],
    this.payments = const [],
    this.giftCode,
    this.couponCode,
  });

  final int id;
  final String orderNumber;
  final String type;
  final String status;
  final int subtotalPoisha;
  final int discountPoisha;
  final int feePoisha;
  final int totalPoisha;
  final String? recipientContact;
  final String? giftMessage;
  final DateTime? paidAt;
  final DateTime? createdAt;
  final List<OrderItemModel> items;
  final List<PaymentModel> payments;
  final String? giftCode;
  final String? couponCode;

  PaymentModel? get latestPayment => payments.isEmpty ? null : payments.last;
  bool get isPaid => status == 'paid';
  bool get isPending => status == 'pending' || status == 'payment_submitted';

  factory OrderModel.fromJson(Map<String, dynamic> json) {
    final gift = json['gift_code'];
    final coupon = json['coupon'];
    return OrderModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      orderNumber: json['order_number']?.toString() ?? '',
      type: json['type']?.toString() ?? 'book',
      status: json['status']?.toString() ?? 'pending',
      subtotalPoisha: (json['subtotal_poisha'] as num?)?.toInt() ?? 0,
      discountPoisha: (json['discount_poisha'] as num?)?.toInt() ?? 0,
      feePoisha: (json['fee_poisha'] as num?)?.toInt() ?? 0,
      totalPoisha: (json['total_poisha'] as num?)?.toInt() ?? 0,
      recipientContact: json['recipient_contact']?.toString(),
      giftMessage: json['gift_message']?.toString(),
      paidAt: DateTime.tryParse(json['paid_at']?.toString() ?? ''),
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      items: (json['items'] as List? ?? const [])
          .whereType<Map>()
          .map((e) => OrderItemModel.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      payments: (json['payments'] as List? ?? const [])
          .whereType<Map>()
          .map((e) => PaymentModel.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      giftCode: gift is Map ? gift['code']?.toString() : (gift?.toString()),
      couponCode: coupon is Map ? coupon['code']?.toString() : json['coupon_code']?.toString(),
    );
  }
}

class WalletTransactionModel {
  const WalletTransactionModel({
    required this.id,
    required this.type,
    required this.amountPoisha,
    required this.balanceAfterPoisha,
    this.description,
    this.createdAt,
  });

  final int id;
  final String type;
  final int amountPoisha;
  final int balanceAfterPoisha;
  final String? description;
  final DateTime? createdAt;

  factory WalletTransactionModel.fromJson(Map<String, dynamic> json) => WalletTransactionModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        type: json['type']?.toString() ?? '',
        amountPoisha: (json['amount_poisha'] as num?)?.toInt() ?? 0,
        balanceAfterPoisha: (json['balance_after_poisha'] as num?)?.toInt() ?? 0,
        description: json['description']?.toString(),
        createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      );
}

class WalletData {
  const WalletData({
    required this.balancePoisha,
    required this.label,
    this.currency = 'BDT',
    this.topupPresets = const [],
    this.transactions = const [],
    this.pendingTopupOrders = const [],
    this.manualAccounts = const {},
  });

  final int balancePoisha;
  final String label;
  final String currency;
  final List<int> topupPresets;
  final List<WalletTransactionModel> transactions;
  final List<OrderModel> pendingTopupOrders;
  final Map<String, ManualAccount> manualAccounts;

  factory WalletData.fromJson(Map<String, dynamic> json) => WalletData(
        balancePoisha: (json['balance_poisha'] as num?)?.toInt() ?? 0,
        label: json['label']?.toString() ?? 'Account Balance',
        currency: json['currency']?.toString() ?? 'BDT',
        topupPresets: (json['topup_presets_poisha'] as List? ?? const [])
            .whereType<num>()
            .map((e) => e.toInt())
            .toList(),
        transactions: (json['transactions'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => WalletTransactionModel.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        pendingTopupOrders: (json['pending_topups'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => OrderModel.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        manualAccounts: ManualAccount.parseAccounts(json['manual_accounts']),
      );
}

class OrderCreationResult {
  const OrderCreationResult({required this.order, required this.accounts, this.raw = const {}});

  final OrderModel order;
  final Map<String, ManualAccount> accounts;
  final Map<String, dynamic> raw;
}

class CouponPreview {
  const CouponPreview({this.valid = false, this.message, this.discountPoisha = 0, this.finalPoisha, this.code});

  final bool valid;
  final String? message;
  final int discountPoisha;
  final int? finalPoisha;
  final String? code;

  factory CouponPreview.fromJson(Map<String, dynamic> json) {
    final data = json['data'] is Map ? Map<String, dynamic>.from(json['data'] as Map) : json;
    return CouponPreview(
      valid: data['valid'] == true,
      message: data['message']?.toString(),
      discountPoisha: (data['discount_poisha'] as num?)?.toInt() ?? 0,
      finalPoisha: (data['final_poisha'] as num?)?.toInt() ?? (data['total_poisha'] as num?)?.toInt(),
      code: data['code']?.toString() ?? data['coupon_code']?.toString(),
    );
  }
}

class SubscriptionPlanInfo {
  const SubscriptionPlanInfo({
    required this.id,
    required this.name,
    required this.slug,
    required this.pricePoisha,
    this.trialDays = 7,
    this.interval = 'month',
    this.description,
  });

  final int id;
  final String name;
  final String slug;
  final int pricePoisha;
  final int trialDays;
  final String interval;
  final String? description;

  factory SubscriptionPlanInfo.fromJson(Map<String, dynamic> json) => SubscriptionPlanInfo(
        id: (json['id'] as num?)?.toInt() ?? 0,
        name: json['name']?.toString() ?? 'LearnVow Premium',
        slug: json['slug']?.toString() ?? 'learnvow-premium',
        pricePoisha: (json['price_poisha'] as num?)?.toInt() ?? (json['price_bdt'] as num?)?.toInt() ?? 0,
        trialDays: (json['trial_days'] as num?)?.toInt() ?? 7,
        interval: json['interval']?.toString() ?? 'month',
        description: json['description']?.toString(),
      );
}

class SubscriptionModel {
  const SubscriptionModel({
    required this.id,
    required this.status,
    this.autoRenewFromWallet = false,
    this.trialEndsAt,
    this.endsAt,
    this.graceEndsAt,
    this.cancelledAt,
    this.plan,
  });

  final int id;
  final String status;
  final bool autoRenewFromWallet;
  final DateTime? trialEndsAt;
  final DateTime? endsAt;
  final DateTime? graceEndsAt;
  final DateTime? cancelledAt;
  final SubscriptionPlanInfo? plan;

  DateTime? get effectiveEnd => trialEndsAt ?? endsAt ?? graceEndsAt;

  factory SubscriptionModel.fromJson(Map<String, dynamic> json) => SubscriptionModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        status: json['status']?.toString() ?? '',
        autoRenewFromWallet: json['auto_renew_from_wallet'] == true,
        trialEndsAt: DateTime.tryParse(json['trial_ends_at']?.toString() ?? ''),
        endsAt: DateTime.tryParse(json['ends_at']?.toString() ?? ''),
        graceEndsAt: DateTime.tryParse(json['grace_ends_at']?.toString() ?? ''),
        cancelledAt: DateTime.tryParse(json['cancelled_at']?.toString() ?? ''),
        plan: json['plan'] is Map
            ? SubscriptionPlanInfo.fromJson(Map<String, dynamic>.from(json['plan'] as Map))
            : null,
      );
}

class SubscriptionStatusData {
  const SubscriptionStatusData({
    required this.plan,
    required this.userPlan,
    required this.canUsePremium,
    required this.hasUsedTrial,
    this.trialDaysRemaining,
    this.subscription,
    this.manualAccounts = const {},
  });

  final SubscriptionPlanInfo plan;
  final String userPlan;
  final bool canUsePremium;
  final bool hasUsedTrial;
  final int? trialDaysRemaining;
  final SubscriptionModel? subscription;
  final Map<String, ManualAccount> manualAccounts;

  factory SubscriptionStatusData.fromJson(Map<String, dynamic> json) => SubscriptionStatusData(
        plan: SubscriptionPlanInfo.fromJson(
          json['plan'] is Map ? Map<String, dynamic>.from(json['plan'] as Map) : const {},
        ),
        userPlan: json['user_plan']?.toString() ?? 'free',
        canUsePremium: json['can_use_premium'] == true,
        hasUsedTrial: json['has_used_trial'] == true,
        trialDaysRemaining: (json['trial_days_remaining'] as num?)?.toInt(),
        subscription: json['subscription'] is Map
            ? SubscriptionModel.fromJson(Map<String, dynamic>.from(json['subscription'] as Map))
            : null,
        manualAccounts: ManualAccount.parseAccounts(json['manual_accounts']),
      );
}

class PrintOrderModel {
  const PrintOrderModel({
    required this.id,
    required this.status,
    this.trackingNumber,
    this.trackingNotes,
    this.courier,
    this.totalPoisha = 0,
    this.createdAt,
    this.bookTitle,
    this.bookSlug,
    this.pdfDownloads = const [],
  });

  final int id;
  final String status;
  final String? trackingNumber;
  final String? trackingNotes;
  final String? courier;
  final int totalPoisha;
  final DateTime? createdAt;
  final String? bookTitle;
  final String? bookSlug;
  final List<Map<String, dynamic>> pdfDownloads;

  factory PrintOrderModel.fromJson(Map<String, dynamic> json) {
    final book = json['book'];
    return PrintOrderModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      status: json['status']?.toString() ?? 'pending',
      trackingNumber: json['tracking_number']?.toString(),
      trackingNotes: json['tracking_notes']?.toString(),
      courier: json['courier']?.toString(),
      totalPoisha: (json['total_poisha'] as num?)?.toInt() ?? 0,
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      bookTitle: book is Map ? book['title']?.toString() : null,
      bookSlug: book is Map ? book['slug']?.toString() : null,
      pdfDownloads: (json['pdf_downloads'] as List? ?? const [])
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList(),
    );
  }
}

class GiftHistoryData {
  const GiftHistoryData({required this.sent, required this.received});

  final List<Map<String, dynamic>> sent;
  final List<Map<String, dynamic>> received;

  factory GiftHistoryData.fromJson(Map<String, dynamic> json) => GiftHistoryData(
        sent: (json['sent'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList(),
        received: (json['received'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList(),
      );
}
