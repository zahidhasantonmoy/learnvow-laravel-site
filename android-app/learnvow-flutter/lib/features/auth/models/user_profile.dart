class UserProfile {
  const UserProfile({
    required this.id,
    required this.name,
    this.email,
    this.phone,
    this.locale = 'en',
    this.country,
    required this.plan,
    required this.status,
    required this.roles,
    this.emailVerified = false,
    this.phoneVerified = false,
    this.emailVerifiedAt,
    this.phoneVerifiedAt,
    this.premiumEndsAt,
  });

  final int id;
  final String name;
  final String? email;
  final String? phone;
  final String locale;
  final String? country;
  final String plan;
  final String status;
  final List<String> roles;
  final bool emailVerified;
  final bool phoneVerified;
  final DateTime? emailVerifiedAt;
  final DateTime? phoneVerifiedAt;
  final DateTime? premiumEndsAt;

  bool get isPremium => plan == 'premium';
  bool get canPurchase =>
      !isBlocked &&
      (email == null || email!.isEmpty || emailVerified) &&
      phoneVerified;
  bool get isBlocked => status == 'suspended' || status == 'banned';
  bool get isAuthor => roles.contains('author');
  bool get isStaff =>
      roles.any((role) => const ['admin', 'super-admin', 'support'].contains(role));
  String get primaryRole {
    if (isAuthor) return 'author';
    if (roles.contains('super-admin')) return 'super-admin';
    if (roles.contains('admin')) return 'admin';
    if (roles.contains('support')) return 'support';
    if (roles.contains('print-partner')) return 'print-partner';
    return 'reader';
  }

  factory UserProfile.fromJson(Map<String, dynamic> json) => UserProfile(
        id: (json['id'] as num?)?.toInt() ?? 0,
        name: json['name']?.toString() ?? '',
        email: json['email']?.toString(),
        phone: json['phone']?.toString(),
        locale: json['locale']?.toString() ?? 'en',
        country: json['country']?.toString(),
        plan: json['plan']?.toString() ?? 'free',
        status: json['status']?.toString() ?? 'active',
        roles: (json['roles'] as List?)?.map((e) => e.toString()).toList() ?? const ['reader'],
        emailVerified: json['email_verified'] == true || json['email_verified_at'] != null,
        phoneVerified: json['phone_verified'] == true || json['phone_verified_at'] != null,
        emailVerifiedAt: DateTime.tryParse(json['email_verified_at']?.toString() ?? ''),
        phoneVerifiedAt: DateTime.tryParse(json['phone_verified_at']?.toString() ?? ''),
        premiumEndsAt: DateTime.tryParse(json['premium_ends_at']?.toString() ?? ''),
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'phone': phone,
        'locale': locale,
        'country': country,
        'plan': plan,
        'status': status,
        'roles': roles,
        'email_verified': emailVerified,
        'phone_verified': phoneVerified,
        'email_verified_at': emailVerifiedAt?.toIso8601String(),
        'phone_verified_at': phoneVerifiedAt?.toIso8601String(),
        'premium_ends_at': premiumEndsAt?.toIso8601String(),
      };
}
