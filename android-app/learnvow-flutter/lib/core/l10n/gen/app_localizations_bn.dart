// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Bengali Bangla (`bn`).
class AppLocalizationsBn extends AppLocalizations {
  AppLocalizationsBn([String locale = 'bn']) : super(locale);

  @override
  String get appName => 'LearnVow';

  @override
  String get tagline => 'শেখার অঙ্গীকার';

  @override
  String get onboardingTitle => 'আপনার ভাষায় পড়ুন';

  @override
  String get onboardingSubtitle =>
      'আপনার পছন্দের ভাষা বেছে নিন। অ্যাকাউন্ট থেকে যেকোনো সময় পরিবর্তন করতে পারবেন।';

  @override
  String get english => 'English';

  @override
  String get bangla => 'বাংলা';

  @override
  String get continueLabel => 'চালিয়ে যান';

  @override
  String get home => 'হোম';

  @override
  String get search => 'খুঁজুন';

  @override
  String get library => 'লাইব্রেরি';

  @override
  String get account => 'অ্যাকাউন্ট';

  @override
  String get browse => 'ব্রাউজ';

  @override
  String get categories => 'ক্যাটাগরি';

  @override
  String get freeBooks => 'ফ্রি বই';

  @override
  String get premium => 'প্রিমিয়াম';

  @override
  String get newBooks => 'নতুন বই';

  @override
  String get popularBooks => 'জনপ্রিয় বই';

  @override
  String get continueReading => 'পড়া চালিয়ে যান';

  @override
  String get seeAll => 'সব দেখুন';

  @override
  String get retry => 'আবার চেষ্টা করুন';

  @override
  String get cancel => 'বাতিল';

  @override
  String get save => 'সংরক্ষণ';

  @override
  String get delete => 'মুছুন';

  @override
  String get confirm => 'নিশ্চিত করুন';

  @override
  String get loading => 'লোড হচ্ছে...';

  @override
  String get offline => 'আপনি অফলাইনে আছেন';

  @override
  String get errorGeneric => 'কিছু একটা সমস্যা হয়েছে। আবার চেষ্টা করুন।';

  @override
  String get emptyBooks => 'কোনো বই পাওয়া যায়নি';

  @override
  String get emptyLibrary => 'আপনার লাইব্রেরি খালি';

  @override
  String get searchHint => 'বই, লেখক বা বিষয় খুঁজুন';

  @override
  String get noResults => 'কোনো ফলাফল পাওয়া যায়নি';

  @override
  String get login => 'লগইন';

  @override
  String get register => 'অ্যাকাউন্ট তৈরি করুন';

  @override
  String get logout => 'লগআউট';

  @override
  String get phone => 'ফোন নম্বর';

  @override
  String get email => 'ইমেইল';

  @override
  String get password => 'পাসওয়ার্ড';

  @override
  String get confirmPassword => 'পাসওয়ার্ড নিশ্চিত করুন';

  @override
  String get name => 'পূর্ণ নাম';

  @override
  String get otp => '৬ সংখ্যার কোড';

  @override
  String get sendOtp => 'OTP পাঠান';

  @override
  String get verify => 'যাচাই করুন';

  @override
  String resendIn(int seconds) {
    return 'আবার পাঠান $seconds সেকেন্ড পরে';
  }

  @override
  String get forgotPassword => 'পাসওয়ার্ড ভুলে গেছেন?';

  @override
  String get resetPassword => 'পাসওয়ার্ড রিসেট';

  @override
  String get or => 'অথবা';

  @override
  String get guest => 'অতিথি';

  @override
  String get loginRequired => 'চালিয়ে যেতে অনুগ্রহ করে লগইন করুন।';

  @override
  String get readNow => 'এখনই পড়ুন';

  @override
  String get listen => 'শুনুন';

  @override
  String get download => 'অফলাইনে ডাউনলোড';

  @override
  String get downloaded => 'ডাউনলোড হয়েছে';

  @override
  String get removeDownload => 'ডাউনলোড মুছুন';

  @override
  String get sample => 'নমুনা';

  @override
  String get buyNow => 'এখনই কিনুন';

  @override
  String get includedInPremium => 'প্রিমিয়ামে আছে';

  @override
  String get free => 'ফ্রি';

  @override
  String pageCount(String count) {
    return '$count পৃষ্ঠা';
  }

  @override
  String ratingLabel(String rating) {
    return '$rating/৫';
  }

  @override
  String get author => 'লেখক';

  @override
  String get description => 'বিবরণ';

  @override
  String get reviews => 'রিভিউ';

  @override
  String get writeReview => 'রিভিউ লিখুন';

  @override
  String get addToWishlist => 'উইশলিস্টে যোগ করুন';

  @override
  String get wishlist => 'উইশলিস্ট';

  @override
  String get report => 'সমস্যা রিপোর্ট করুন';

  @override
  String get share => 'শেয়ার';

  @override
  String get series => 'সিরিজ';

  @override
  String get myLibrary => 'আমার লাইব্রেরি';

  @override
  String get owned => 'কেনা বই';

  @override
  String get completed => 'সমাপ্ত';

  @override
  String readingProgress(String percent) {
    return '$percent% পড়া হয়েছে';
  }

  @override
  String get readerAppNotice =>
      'ওয়েবসাইটে কেনা বই এখানে আপনার লাইব্রেরিতে দেখা যাবে। এই অ্যাপটি আপনার LearnVow লাইব্রেরি পড়ার জন্য।';

  @override
  String get accountBalance => 'অ্যাকাউন্ট ব্যালেন্স';

  @override
  String get topUp => 'টপ-আপ';

  @override
  String get orders => 'অর্ডার';

  @override
  String get subscriptions => 'সাবস্ক্রিপশন';

  @override
  String get checkout => 'চেকআউট';

  @override
  String get payWithBalance => 'অ্যাকাউন্ট ব্যালেন্স দিয়ে দিন';

  @override
  String get manualPayment => 'ম্যানুয়াল পেমেন্ট';

  @override
  String get bkash => 'বিকাশ';

  @override
  String get nagad => 'নগদ';

  @override
  String get trxId => 'ট্রানজেকশন আইডি (TrxID)';

  @override
  String get sendMoneyTo => 'টাকা পাঠান';

  @override
  String get submitPayment => 'পেমেন্ট জমা দিন';

  @override
  String get pendingVerification => 'যাচাইয়ের অপেক্ষায়';

  @override
  String get fixTrxId => 'TrxID সংশোধন';

  @override
  String get couponCode => 'কুপন কোড';

  @override
  String get applyCoupon => 'কুপন প্রয়োগ';

  @override
  String get giftBook => 'উপহার পাঠান';

  @override
  String get redeemGift => 'উপহার রিডিম করুন';

  @override
  String get printOrder => 'প্রিন্ট কপি অর্ডার';

  @override
  String get printPdf => 'প্রিন্ট-রেডি PDF';

  @override
  String get settings => 'সেটিংস';

  @override
  String get language => 'ভাষা';

  @override
  String get theme => 'থিম';

  @override
  String get light => 'লাইট';

  @override
  String get dark => 'ডার্ক';

  @override
  String get system => 'সিস্টেম';

  @override
  String get bengaliNumerals => 'বাংলা সংখ্যা';

  @override
  String get devices => 'ডিভাইস';

  @override
  String get manageDevices => 'ডিভাইস ব্যবস্থাপনা';

  @override
  String get support => 'সাপোর্ট';

  @override
  String get newTicket => 'নতুন সাপোর্ট টিকিট';

  @override
  String get subject => 'বিষয়';

  @override
  String get message => 'বার্তা';

  @override
  String get reply => 'উত্তর দিন';

  @override
  String get deleteAccount => 'অ্যাকাউন্ট মুছুন';

  @override
  String get deleteAccountWarning =>
      'এটি আপনার অ্যাকাউন্ট স্থায়ীভাবে নিষ্ক্রিয় ও বেনামি করে দেবে। এই কাজটি ফিরিয়ে আনা যাবে না।';

  @override
  String get typeDelete => 'নিশ্চিত করতে DELETE লিখুন';

  @override
  String get profile => 'প্রোফাইল';

  @override
  String get editProfile => 'প্রোফাইল সম্পাদনা';

  @override
  String get changePassword => 'পাসওয়ার্ড পরিবর্তন';

  @override
  String get currentPassword => 'বর্তমান পাসওয়ার্ড';

  @override
  String get newPassword => 'নতুন পাসওয়ার্ড';

  @override
  String get notifications => 'নোটিফিকেশন';

  @override
  String get collections => 'কালেকশন';

  @override
  String get newCollection => 'নতুন কালেকশন';

  @override
  String get readingStats => 'পড়ার পরিসংখ্যান';

  @override
  String get goals => 'লক্ষ্য';

  @override
  String get vocabulary => 'শব্দভাণ্ডার';

  @override
  String get quiz => 'ফ্ল্যাশকার্ড কুইজ';

  @override
  String get referEarn => 'রেফার ও আয়';

  @override
  String get bookClubs => 'বুক ক্লাব';

  @override
  String get authorStudio => 'অথর স্টুডিও';

  @override
  String get earnings => 'আয়';

  @override
  String get payouts => 'পে-আউট';

  @override
  String get applyAuthor => 'লেখক হতে আবেদন করুন';

  @override
  String get applicationStatus => 'আবেদনের অবস্থা';

  @override
  String get noInternet =>
      'ইন্টারনেট সংযোগ নেই। অফলাইনে যা আছে তা দেখানো হচ্ছে।';

  @override
  String get serverError =>
      'সার্ভার এখন পাওয়া যাচ্ছে না। পরে আবার চেষ্টা করুন।';

  @override
  String get unauthorized => 'আপনার সেশনের মেয়াদ শেষ হয়েছে। আবার লগইন করুন।';

  @override
  String get sessionExpired =>
      'আপনার সেশনের মেয়াদ শেষ হয়েছে। আবার লগইন করুন।';

  @override
  String get deviceLimit =>
      'সর্বোচ্চ ৩টি ডিভাইসের সীমা পূর্ণ হয়েছে। চালিয়ে যেতে একটি ডিভাইস সরান।';

  @override
  String get accountBlocked =>
      'আপনার অ্যাকাউন্ট সক্রিয় নয়। অনুগ্রহ করে সাপোর্টে যোগাযোগ করুন।';

  @override
  String get verifyEmail => 'ইমেইল যাচাই';

  @override
  String get verifyPhone => 'ফোন যাচাই';

  @override
  String get verifyEmailPrompt => 'কেনার আগে আপনার ইমেইল যাচাই করুন।';

  @override
  String get verifyPhonePrompt =>
      'কেনার আগে SMS OTP দিয়ে ফোন নম্বর যাচাই করুন।';

  @override
  String get verificationCode => 'যাচাইকরণ কোড';

  @override
  String get resendCode => 'কোড আবার পাঠান';

  @override
  String get noAds => 'বিজ্ঞাপনমুক্ত পাঠ';

  @override
  String get premiumTitle => 'LearnVow প্রিমিয়াম';

  @override
  String get premiumSubtitle =>
      'প্রিমিয়াম বইয়ে সীমাহীন প্রবেশ, বিজ্ঞাপনমুক্ত।';

  @override
  String get startFreeTrial => '৭ দিনের ফ্রি ট্রায়াল শুরু করুন';

  @override
  String get renew => 'নবায়ন';

  @override
  String get cancelSubscription => 'সাবস্ক্রিপশন বাতিল';

  @override
  String get autoRenew => 'অ্যাকাউন্ট ব্যালেন্স থেকে অটো-নবায়ন';

  @override
  String get orderDetails => 'অর্ডারের বিবরণ';

  @override
  String get invoice => 'ইনভয়েস';

  @override
  String get addedToLibrary => 'আপনার লাইব্রেরিতে যোগ হয়েছে';

  @override
  String get removed => 'সরানো হয়েছে';

  @override
  String get success => 'সফল';

  @override
  String get done => 'সম্পন্ন';

  @override
  String get close => 'বন্ধ';

  @override
  String get open => 'খুলুন';

  @override
  String get bookNotFound => 'বই পাওয়া যায়নি';

  @override
  String get featureUnavailable => 'এই সুবিধাটি এখন উপলব্ধ নয়।';

  @override
  String get downloadStarted => 'ডাউনলোড শুরু হয়েছে';

  @override
  String get downloadReady => 'ডাউনলোড সম্পন্ন';

  @override
  String get premiumOfflineLocked =>
      'প্রিমিয়ামের মেয়াদ শেষ হওয়ায় এই অফলাইন ডাউনলোড লক করা হয়েছে।';

  @override
  String syncPending(int count) {
    return '$countটি পরিবর্তন সিঙ্কের অপেক্ষায়';
  }

  @override
  String get synced => 'সব পরিবর্তন সিঙ্ক হয়েছে';

  @override
  String get sleepTimer => 'স্লিপ টাইমার';

  @override
  String get speed => 'গতি';

  @override
  String get chapters => 'চ্যাপ্টার';

  @override
  String get noChapters => 'কোনো অডিও চ্যাপ্টার নেই';

  @override
  String get version => 'সংস্করণ';

  @override
  String get audio => 'অডিওবুক';

  @override
  String get skipBack => '১৫ সেকেন্ড পেছনে';

  @override
  String get skipForward => '১৫ সেকেন্ড সামনে';

  @override
  String get play => 'চালান';

  @override
  String get pause => 'বিরতি';

  @override
  String get resume => 'চালিয়ে যান';

  @override
  String get minutes => 'মিনিট';

  @override
  String get days => 'দিন';

  @override
  String get availableBalance => 'উপলব্ধ ব্যালেন্স';

  @override
  String get requestPayout => 'পে-আউট অনুরোধ';

  @override
  String get minimumPayout => 'সর্বনিম্ন পে-আউট';

  @override
  String get amount => 'পরিমাণ';

  @override
  String get enterTrx => 'TrxID লিখুন';

  @override
  String get senderNumber => 'প্রেরকের নম্বর (ঐচ্ছিক)';

  @override
  String get paymentAccounts => 'পেমেন্ট অ্যাকাউন্ট';

  @override
  String get copy => 'কপি';

  @override
  String get copied => 'কপি হয়েছে';

  @override
  String get offlineLibrary => 'অফলাইন লাইব্রেরি';

  @override
  String get notebook => 'নোটবুক';

  @override
  String get dictionary => 'অভিধান';

  @override
  String get bookmarks => 'বুকমার্ক';

  @override
  String get highlights => 'হাইলাইট';

  @override
  String get notes => 'নোট';

  @override
  String get lookupWord => 'শব্দ খুঁজুন';

  @override
  String get noDefinitions => 'কোনো অর্থ পাওয়া যায়নি';

  @override
  String get playFlavorTitle => 'LearnVow রিডার';

  @override
  String get playFlavorBody =>
      'LearnVow ওয়েবসাইট থেকে বই ও প্রিমিয়াম কিনুন। আপনার লাইব্রেরিতে থাকা বই এখানে পড়তে ও শুনতে পারবেন।';

  @override
  String get orderSummary => 'অর্ডারের সারসংক্ষেপ';

  @override
  String get total => 'মোট';

  @override
  String get subtotal => 'উপমোট';

  @override
  String get discount => 'ছাড়';

  @override
  String get paymentMethod => 'পেমেন্ট পদ্ধতি';

  @override
  String get selectPayment => 'পেমেন্ট পদ্ধতি বাছুন';

  @override
  String get cod => 'ক্যাশ অন ডেলিভারি';

  @override
  String get shippingName => 'প্রাপকের নাম';

  @override
  String get shippingPhone => 'ফোন নম্বর';

  @override
  String get shippingAddress => 'ডেলিভারি ঠিকানা';

  @override
  String get shippingCity => 'শহর';

  @override
  String get quantity => 'সংখ্যা';

  @override
  String get placeOrder => 'অর্ডার করুন';

  @override
  String get statusLabel => 'অবস্থা';

  @override
  String get planLabel => 'প্ল্যান';

  @override
  String get roleLabel => 'রোল';

  @override
  String get notificationEmpty => 'এখনো কোনো নোটিফিকেশন নেই';

  @override
  String get addToCollection => 'কালেকশনে যোগ করুন';

  @override
  String get remove => 'সরান';

  @override
  String get edit => 'সম্পাদনা';

  @override
  String get create => 'তৈরি করুন';

  @override
  String get submit => 'জমা দিন';

  @override
  String get revoke => 'বাতিল করুন';

  @override
  String get currentDevice => 'এই ডিভাইস';

  @override
  String get twoFactor => 'যাচাইকরণ';

  @override
  String get unavailableOffline => 'এই সুবিধার জন্য ইন্টারনেট প্রয়োজন।';

  @override
  String get offlineDownloadUnavailable =>
      'এই বইয়ের অফলাইন কপি পাওয়া যাচ্ছে না।';

  @override
  String get changesSaved => 'পরিবর্তন সংরক্ষিত হয়েছে';

  @override
  String get enterValidValue => 'অনুগ্রহ করে সঠিক মান দিন।';

  @override
  String get selectBook => 'একটি বই বাছুন';

  @override
  String get reason => 'কারণ';

  @override
  String get details => 'বিস্তারিত';

  @override
  String get monthly => 'মাস';

  @override
  String get evidenceUrl => 'প্রমাণের URL (ঐচ্ছিক)';
}
