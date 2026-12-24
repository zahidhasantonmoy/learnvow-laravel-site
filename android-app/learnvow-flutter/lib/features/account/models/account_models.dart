class DeviceModel {
  const DeviceModel({
    required this.id,
    required this.deviceId,
    this.deviceName,
    required this.platform,
    this.lastSeenAt,
    this.revokedAt,
  });

  final int id;
  final String deviceId;
  final String? deviceName;
  final String platform;
  final DateTime? lastSeenAt;
  final DateTime? revokedAt;

  bool get isActive => revokedAt == null;

  factory DeviceModel.fromJson(Map<String, dynamic> json) => DeviceModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        deviceId: json['device_id']?.toString() ?? '',
        deviceName: json['device_name']?.toString(),
        platform: json['platform']?.toString() ?? 'android',
        lastSeenAt: DateTime.tryParse(json['last_seen_at']?.toString() ?? ''),
        revokedAt: DateTime.tryParse(json['revoked_at']?.toString() ?? ''),
      );
}

class DeviceListData {
  const DeviceListData({required this.maxDevices, required this.activeCount, required this.devices});

  final int maxDevices;
  final int activeCount;
  final List<DeviceModel> devices;

  factory DeviceListData.fromJson(Map<String, dynamic> json) => DeviceListData(
        maxDevices: (json['max_devices'] as num?)?.toInt() ?? 3,
        activeCount: (json['active_count'] as num?)?.toInt() ?? 0,
        devices: (json['devices'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => DeviceModel.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
      );
}

class TicketMessageModel {
  const TicketMessageModel({
    required this.id,
    required this.senderRole,
    required this.body,
    this.createdAt,
    this.senderName,
  });

  final int id;
  final String senderRole;
  final String body;
  final DateTime? createdAt;
  final String? senderName;

  bool get isFromReader => senderRole == 'reader' || senderRole == 'user';

  factory TicketMessageModel.fromJson(Map<String, dynamic> json) => TicketMessageModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        senderRole: json['sender_role']?.toString() ?? 'reader',
        body: json['body']?.toString() ?? '',
        createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
        senderName: json['sender_name']?.toString() ?? (json['sender'] is Map ? (json['sender'] as Map)['name']?.toString() : null),
      );
}

class SupportTicketModel {
  const SupportTicketModel({
    required this.id,
    required this.ticketNumber,
    required this.subject,
    required this.status,
    this.createdAt,
    this.lastRepliedAt,
    this.messages = const [],
    this.lastMessage,
  });

  final int id;
  final String ticketNumber;
  final String subject;
  final String status;
  final DateTime? createdAt;
  final DateTime? lastRepliedAt;
  final List<TicketMessageModel> messages;
  final String? lastMessage;

  factory SupportTicketModel.fromJson(Map<String, dynamic> json) {
    final messages = (json['messages'] as List? ?? const [])
        .whereType<Map>()
        .map((e) => TicketMessageModel.fromJson(Map<String, dynamic>.from(e)))
        .toList();
    final last = json['last_message'];
    return SupportTicketModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      ticketNumber: json['ticket_number']?.toString() ?? '',
      subject: json['subject']?.toString() ?? '',
      status: json['status']?.toString() ?? 'open',
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      lastRepliedAt: DateTime.tryParse(json['last_replied_at']?.toString() ?? ''),
      messages: messages,
      lastMessage: last is Map ? last['body']?.toString() : (last?.toString() ?? (messages.isEmpty ? null : messages.last.body)),
    );
  }
}

class AppNotification {
  const AppNotification({
    required this.id,
    required this.title,
    required this.body,
    this.readAt,
    this.createdAt,
    this.actionUrl,
    this.event,
  });

  final String id;
  final String title;
  final String body;
  final DateTime? readAt;
  final DateTime? createdAt;
  final String? actionUrl;
  final String? event;

  bool get isUnread => readAt == null;

  factory AppNotification.fromJson(Map<String, dynamic> json) {
    final data = json['data'] is Map ? Map<String, dynamic>.from(json['data'] as Map) : <String, dynamic>{};
    return AppNotification(
      id: json['id']?.toString() ?? '',
      title: data['title']?.toString() ?? json['title']?.toString() ?? '',
      body: data['body']?.toString() ?? data['message']?.toString() ?? '',
      readAt: DateTime.tryParse(json['read_at']?.toString() ?? ''),
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      actionUrl: data['action_url']?.toString(),
      event: data['event']?.toString() ?? json['type']?.toString(),
    );
  }
}

class NotificationInbox {
  const NotificationInbox({required this.unreadCount, required this.items});

  final int unreadCount;
  final List<AppNotification> items;

  factory NotificationInbox.fromJson(Map<String, dynamic> json) => NotificationInbox(
        unreadCount: (json['unread_count'] as num?)?.toInt() ?? 0,
        items: (json['data'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => AppNotification.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
      );
}

class CollectionBook {
  const CollectionBook({required this.id, required this.slug, required this.title, this.author, this.coverUrl});

  final int id;
  final String slug;
  final String title;
  final String? author;
  final String? coverUrl;

  factory CollectionBook.fromJson(Map<String, dynamic> json) {
    final covers = json['covers'];
    String? cover;
    if (covers is Map) cover = (covers['card'] ?? covers['thumb'])?.toString();
    final author = json['author'];
    return CollectionBook(
      id: (json['id'] as num?)?.toInt() ?? 0,
      slug: json['slug']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      author: author is Map ? author['pen_name']?.toString() : null,
      coverUrl: cover,
    );
  }
}

class CollectionModel {
  const CollectionModel({
    required this.id,
    required this.name,
    this.description,
    this.isPublic = false,
    this.books = const [],
    this.createdAt,
  });

  final int id;
  final String name;
  final String? description;
  final bool isPublic;
  final List<CollectionBook> books;
  final DateTime? createdAt;

  factory CollectionModel.fromJson(Map<String, dynamic> json) => CollectionModel(
        id: (json['id'] as num?)?.toInt() ?? 0,
        name: json['name']?.toString() ?? '',
        description: json['description']?.toString(),
        isPublic: json['is_public'] == true,
        books: (json['books'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => CollectionBook.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
        createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
      );
}

class VocabularyEntryModel {
  const VocabularyEntryModel({
    required this.id,
    required this.word,
    this.meaningBn,
    this.meaningEn,
    this.pronunciation,
    this.masteryLevel = 0,
    this.bookTitle,
  });

  final int id;
  final String word;
  final String? meaningBn;
  final String? meaningEn;
  final String? pronunciation;
  final int masteryLevel;
  final String? bookTitle;

  factory VocabularyEntryModel.fromJson(Map<String, dynamic> json) {
    final book = json['book'];
    return VocabularyEntryModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      word: json['word']?.toString() ?? '',
      meaningBn: json['meaning_bn']?.toString(),
      meaningEn: json['meaning_en']?.toString(),
      pronunciation: json['pronunciation']?.toString(),
      masteryLevel: (json['mastery_level'] as num?)?.toInt() ?? 0,
      bookTitle: book is Map ? book['title']?.toString() : null,
    );
  }
}

class ReadingStatsData {
  const ReadingStatsData({
    this.todayMinutes = 0,
    this.dailyProgressPct = 0,
    this.totalReadingMinutes = 0,
    this.booksStarted = 0,
    this.booksCompleted = 0,
    this.currentStreakDays = 0,
    this.longestStreakDays = 0,
    this.dailyTarget = 20,
    this.weeklyTarget = 1,
    this.yearlyTarget = 12,
  });

  final int todayMinutes;
  final int dailyProgressPct;
  final int totalReadingMinutes;
  final int booksStarted;
  final int booksCompleted;
  final int currentStreakDays;
  final int longestStreakDays;
  final int dailyTarget;
  final int weeklyTarget;
  final int yearlyTarget;

  factory ReadingStatsData.fromJson(Map<String, dynamic> json) {
    final goal = json['goal'] is Map ? Map<String, dynamic>.from(json['goal'] as Map) : const <String, dynamic>{};
    return ReadingStatsData(
      todayMinutes: (json['today_minutes'] as num?)?.toInt() ?? 0,
      dailyProgressPct: (json['daily_progress_pct'] as num?)?.toInt() ?? 0,
      totalReadingMinutes: (json['total_reading_minutes'] as num?)?.toInt() ?? 0,
      booksStarted: (json['books_started'] as num?)?.toInt() ?? 0,
      booksCompleted: (json['books_completed'] as num?)?.toInt() ?? 0,
      currentStreakDays: (json['current_streak_days'] as num?)?.toInt() ?? 0,
      longestStreakDays: (json['longest_streak_days'] as num?)?.toInt() ?? 0,
      dailyTarget: (goal['daily_minutes_target'] as num?)?.toInt() ?? 20,
      weeklyTarget: (goal['weekly_books_target'] as num?)?.toInt() ?? 1,
      yearlyTarget: (goal['yearly_books_target'] as num?)?.toInt() ?? 12,
    );
  }
}

class ClubModel {
  const ClubModel({
    required this.id,
    required this.name,
    required this.slug,
    this.description,
    this.membersCount = 0,
    this.bookTitle,
    this.ownerName,
  });

  final int id;
  final String name;
  final String slug;
  final String? description;
  final int membersCount;
  final String? bookTitle;
  final String? ownerName;

  factory ClubModel.fromJson(Map<String, dynamic> json) {
    final book = json['book'];
    final owner = json['owner'];
    return ClubModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
      description: json['description']?.toString(),
      membersCount: (json['members_count'] as num?)?.toInt() ?? 0,
      bookTitle: book is Map ? book['title']?.toString() : null,
      ownerName: owner is Map ? owner['name']?.toString() : null,
    );
  }
}

class ClubPostModel {
  const ClubPostModel({required this.id, required this.body, this.userName, this.createdAt});

  final int id;
  final String body;
  final String? userName;
  final DateTime? createdAt;

  factory ClubPostModel.fromJson(Map<String, dynamic> json) {
    final user = json['user'];
    return ClubPostModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      body: json['body']?.toString() ?? '',
      userName: user is Map ? user['name']?.toString() : null,
      createdAt: DateTime.tryParse(json['created_at']?.toString() ?? ''),
    );
  }
}

class ClubDetailData {
  const ClubDetailData({required this.club, required this.posts, this.isMember = true});

  final ClubModel club;
  final List<ClubPostModel> posts;
  final bool isMember;

  factory ClubDetailData.fromJson(Map<String, dynamic> json) => ClubDetailData(
        club: ClubModel.fromJson(
          json['data'] is Map ? Map<String, dynamic>.from(json['data'] as Map) : json,
        ),
        posts: (json['posts'] as List? ?? const [])
            .whereType<Map>()
            .map((e) => ClubPostModel.fromJson(Map<String, dynamic>.from(e)))
            .toList(),
      );
}

class ReferralData {
  const ReferralData({
    required this.referralCode,
    required this.inviteUrl,
    required this.rewardDays,
    required this.monthlyCap,
    required this.monthlyUsed,
    required this.totalRewarded,
    required this.totalBonusDays,
    this.referrals = const [],
  });

  final String referralCode;
  final String inviteUrl;
  final int rewardDays;
  final int monthlyCap;
  final int monthlyUsed;
  final int totalRewarded;
  final int totalBonusDays;
  final List<Map<String, dynamic>> referrals;

  factory ReferralData.fromJson(Map<String, dynamic> json) {
    final data = json['data'] is Map ? Map<String, dynamic>.from(json['data'] as Map) : json;
    return ReferralData(
      referralCode: data['referral_code']?.toString() ?? '',
      inviteUrl: data['invite_url']?.toString() ?? '',
      rewardDays: (data['reward_days'] as num?)?.toInt() ?? 7,
      monthlyCap: (data['monthly_cap'] as num?)?.toInt() ?? 5,
      monthlyUsed: (data['monthly_used'] as num?)?.toInt() ?? 0,
      totalRewarded: (data['total_rewarded'] as num?)?.toInt() ?? 0,
      totalBonusDays: (data['total_bonus_days'] as num?)?.toInt() ?? 0,
      referrals: (data['referrals'] as List? ?? const [])
          .whereType<Map>()
          .map((e) => Map<String, dynamic>.from(e))
          .toList(),
    );
  }
}

class AuthorApplicationData {
  const AuthorApplicationData({this.status, this.rejectionReason, this.submittedAt, this.approvedAt, this.canApply = true, this.roles = const []});

  final String? status;
  final String? rejectionReason;
  final DateTime? submittedAt;
  final DateTime? approvedAt;
  final bool canApply;
  final List<String> roles;

  factory AuthorApplicationData.fromJson(Map<String, dynamic> json) {
    final app = json['data'] ?? json['application'];
    final map = app is Map ? Map<String, dynamic>.from(app) : <String, dynamic>{};
    return AuthorApplicationData(
      status: map['status']?.toString() ?? json['status']?.toString(),
      rejectionReason: map['rejection_reason']?.toString() ?? json['rejection_reason']?.toString(),
      submittedAt: DateTime.tryParse(map['submitted_at']?.toString() ?? map['created_at']?.toString() ?? ''),
      approvedAt: DateTime.tryParse(map['approved_at']?.toString() ?? ''),
      canApply: json['can_apply'] != false,
      roles: (json['roles'] as List? ?? const []).map((e) => e.toString()).toList(),
    );
  }
}
