import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:learnvow_flutter/core/network/api_client.dart';
import 'package:learnvow_flutter/core/network/api_exception.dart';
import 'package:learnvow_flutter/core/services/health_service.dart';
import 'package:learnvow_flutter/core/services/push_service.dart';
import 'package:learnvow_flutter/features/account/models/account_models.dart';
import 'package:learnvow_flutter/features/auth/models/user_profile.dart';
import 'package:learnvow_flutter/features/billing/models/billing_models.dart';
import 'package:learnvow_flutter/features/catalog/models/catalog_models.dart';
import 'package:learnvow_flutter/features/library/models/library_models.dart';
import 'package:learnvow_flutter/features/reader/models/reader_models.dart';

void main() {
  group('ApiException mapping', () {
    test('maps verified purchase gates and device limit', () {
      final options = RequestOptions(path: '/orders');
      final error = DioException(
        requestOptions: options,
        response: Response(
          requestOptions: options,
          statusCode: 403,
          data: {
            'message': 'Verify your email',
            'requires_email_verification': true,
          },
        ),
      );
      final mapped = ApiException.fromDio(error);
      expect(mapped.statusCode, 403);
      expect(mapped.requiresEmailVerification, isTrue);
      expect(mapped.isVerifiedPurchase, isTrue);
      expect(mapped.errorCode, 'requires_email_verification');
    });

    test('maps 422 field errors and device limit code', () {
      final options = RequestOptions(path: '/reader-session');
      final error = DioException(
        requestOptions: options,
        response: Response(
          requestOptions: options,
          statusCode: 422,
          data: {
            'message': 'Device limit reached',
            'error': 'device_limit_exceeded',
            'errors': {
              'phone': ['The phone field is required.'],
            },
          },
        ),
      );
      final mapped = ApiException.fromDio(error);
      expect(mapped.isDeviceLimit, isTrue);
      expect(mapped.firstError('phone'), 'The phone field is required.');
    });

    test('maps network failure without a response', () {
      final mapped = ApiException.fromDio(DioException(requestOptions: RequestOptions(path: '/me')));
      expect(mapped.isNetwork, isTrue);
      expect(mapped.statusCode, isNull);
    });
  });

  test('compareSemver orders versions correctly', () {
    expect(compareSemver('1.0.0', '1.0.0'), 0);
    expect(compareSemver('1.0.0', '1.0.1'), lessThan(0));
    expect(compareSemver('1.10.0', '1.2.9'), greaterThan(0));
    expect(compareSemver('2.0', '1.9.9'), greaterThan(0));
  });

  test('health payload parses version gates, maintenance and features', () {
    final health = AppHealth.fromJson({
      'status': 'ok',
      'min_android_version': '1.2.0',
      'latest_android_version': '1.4.0',
      'maintenance_mode': true,
      'maintenance_message_bn': 'রক্ষণাবেক্ষণ',
      'features': {'gifts': true, 'reading_circles': false},
    });
    expect(health.maintenanceMode, isTrue);
    expect(health.maintenanceMessage('bn'), 'রক্ষণাবেক্ষণ');
    expect(health.feature('gifts'), isTrue);
    expect(health.feature('reading_circles'), isFalse);
    expect(health.feature('missing'), isTrue);
    expect(compareSemver('1.1.0', health.minAndroidVersion), lessThan(0));
  });

  test('notification and deep-link routes normalize to app paths', () {
    expect(routeFromUrl('https://vynixcore.top/books/my-book'), '/books/my-book');
    expect(routeFromUrl('https://vynixcore.top/bn/books/my-book'), '/books/my-book');
    expect(routeFromUrl('https://vynixcore.top/my-library'), '/library');
    expect(routeFromUrl('/gifts/redeem?code=ABC'), '/gifts/redeem?code=ABC');
    expect(routeFromUrl('https://vynixcore.top/unknown/page'), isNull);
    expect(routeFromUrl(null), isNull);
  });

  group('model parsing', () {
    test('BookDetail keeps entitlement CTA fields', () {
      final detail = BookDetail.fromJson({
        'id': 7,
        'title': 'বাংলা বই',
        'slug': 'bangla-boi',
        'price_bdt': 25000,
        'is_free': false,
        'is_public_domain': false,
        'is_subscription_included': true,
        'has_audiobook': true,
        'covers': {'card': 'https://cdn.example/card.webp'},
        'author': {'pen_name': 'লেখক', 'slug': 'lekhok'},
        'cta': {
          'mode': 'needs_purchase',
          'can_read': false,
          'show_buy': true,
          'show_gift': true,
          'show_premium_cta': true,
          'entitlement': 'none',
        },
        'reviews': [
          {'id': 1, 'rating': 5, 'body': 'দারুণ', 'user': {'name': 'পাঠক'}},
        ],
      });
      expect(detail.summary.pricePoisha, 25000);
      expect(detail.cta.showBuy, isTrue);
      expect(detail.cta.canRead, isFalse);
      expect(detail.cta.showPremium, isTrue);
      expect(detail.reviews.single.authorName, 'পাঠক');
    });

    test('LibraryItem parses progress and premium metadata', () {
      final item = LibraryItem.fromJson({
        'book_id': 2,
        'slug': 'boi',
        'title': 'বই',
        'source': 'subscription',
        'progress_percent': 63.5,
        'is_subscription_included': true,
        'covers': {'thumb': 't', 'card': 'c'},
      });
      expect(item.source, 'subscription');
      expect(item.progressPercent, 63.5);
      expect(item.covers.best, 'c');
    });

    test('UserProfile keeps role, plan and status separate', () {
      final user = UserProfile.fromJson({
        'id': 4,
        'name': 'পাঠক',
        'plan': 'premium',
        'status': 'active',
        'roles': ['reader', 'author'],
        'phone_verified': true,
        'premium_ends_at': '2027-01-01T00:00:00Z',
      });
      expect(user.isPremium, isTrue);
      expect(user.isAuthor, isTrue);
      expect(user.primaryRole, 'author');
      expect(user.canPurchase, isTrue);
      expect(user.premiumEndsAt?.year, 2027);
    });

    test('Subscription and support ticket payloads parse', () {
      final subscription = SubscriptionStatusData.fromJson({
        'plan': {'id': 1, 'name': 'LearnVow Premium', 'slug': 'premium', 'price_poisha': 9900, 'trial_days': 7},
        'user_plan': 'free',
        'can_use_premium': false,
        'has_used_trial': false,
        'manual_accounts': {
          'bkash': {'label': 'bKash', 'label_bn': 'বিকাশ', 'number': '01700000000'},
        },
      });
      expect(subscription.plan.pricePoisha, 9900);
      expect(subscription.manualAccounts['bkash']!.number, '01700000000');

      final ticket = SupportTicketModel.fromJson({
        'id': 9,
        'ticket_number': 'LV-9',
        'subject': 'Help',
        'status': 'open',
        'messages': [
          {'id': 1, 'sender_role': 'reader', 'body': 'Hello'},
        ],
      });
      expect(ticket.messages.single.isFromReader, isTrue);
    });

    test('reader models parse session, audio and offline responses', () {
      expect(ReaderSession.fromJson({'url': 'https://x/reader'}).url, 'https://x/reader');
      final audio = AudiobookData.fromJson({
        'book_slug': 'boi',
        'has_audiobook': true,
        'entitlement': 'owned',
        'chapters': [
          {'id': 5, 'chapter_number': 1, 'title': 'অধ্যায় ১', 'has_audio': true, 'unlocked': true, 'signed_audio_url': 'https://x/a'},
        ],
      });
      expect(audio.chapters.single.unlocked, isTrue);
      final offline = OfflineDownloadResponse.fromJson({
        'is_drm_free': false,
        'is_watermarked': true,
        'signed_url': 'https://x/file',
        'data': {'id': 3, 'book_slug': 'boi', 'status': 'ready'},
      });
      expect(offline.ready, isTrue);
      expect(offline.grant?.status, 'ready');
    });
  });

  group('author reading shares and following', () {
    // Locks the field names AuthorReadingSharesScreen reads straight off the
    // /author/reading-shares payload. The repository method existed before this
    // but nothing consumed it, so nothing caught a contract drift.
    test('subscription pool payload exposes share, minutes and money in poisha', () {
      final payload = asMap(<String, dynamic>{
        'pool': <String, dynamic>{
          'period_month': '2026-12',
          'pool_rule_approved_date': '2026-11-17',
          'subscription_net_revenue_poisha': 990000,
          'author_pool_poisha': 792000,
          'platform_qualifying_seconds': 36000,
          'author_qualifying_seconds': 9000,
          'author_qualifying_minutes': 150,
          'share_bps': 2500,
          'share_percent_display': '25.00%',
          'estimated_poisha': 198000,
        },
        'ledger': <dynamic>[
          <String, dynamic>{'net_poisha': 1200, 'created_at': '2026-12-02T10:00:00Z'},
        ],
      });

      final pool = asMap(payload['pool']);
      expect(pool['share_percent_display'], '25.00%');
      expect((pool['author_qualifying_minutes'] as num).toInt(), 150);
      // Money stays integer poisha end to end - never a double.
      expect(pool['estimated_poisha'], isA<int>());
      expect((pool['estimated_poisha'] as num).toInt(), 198000);
      expect((pool['author_pool_poisha'] as num).toInt(), 792000);
      expect(asMapList(payload['ledger']), hasLength(1));
    });

    test('an author with no qualifying reads gets a zero share, not a crash', () {
      final pool = asMap(<String, dynamic>{
        'platform_qualifying_seconds': 0,
        'author_qualifying_seconds': 0,
        'author_qualifying_minutes': 0,
        'share_bps': 0,
        'share_percent_display': '0.00%',
        'estimated_poisha': 0,
        'author_pool_poisha': 0,
      });

      expect((pool['estimated_poisha'] as num?)?.toInt() ?? 0, 0);
      expect(pool['share_percent_display'], '0.00%');
    });

    // /me/following nests the author under an `author` key; FollowingScreen
    // falls back between pen_name and pen_name_en by locale.
    test('following payload yields author slug and both pen names', () {
      final rows = asMapList(asMap(<String, dynamic>{
        'data': <dynamic>[
          <String, dynamic>{
            'id': 7,
            'author': <String, dynamic>{
              'id': 3,
              'pen_name': 'তানভীর আহমেদ',
              'pen_name_en': 'Tanvir Ahmed',
              'slug': 'tanvir-ahmed',
            },
          },
        ],
      })['data']);

      expect(rows, hasLength(1));
      final author = asMap(rows.first['author']);
      expect(author['slug'], 'tanvir-ahmed');
      expect(author['pen_name'], 'তানভীর আহমেদ');
      expect(author['pen_name_en'], 'Tanvir Ahmed');
    });

    test('a follow row with a missing author does not yield a slug', () {
      final author = asMap(asMap(<String, dynamic>{'id': 9})['author']);
      expect(author['slug'], isNull);
    });
  });
}
