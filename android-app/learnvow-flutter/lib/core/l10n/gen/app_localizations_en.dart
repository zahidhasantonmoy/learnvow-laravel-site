// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for English (`en`).
class AppLocalizationsEn extends AppLocalizations {
  AppLocalizationsEn([String locale = 'en']) : super(locale);

  @override
  String get appName => 'LearnVow';

  @override
  String get tagline => 'A vow to learn';

  @override
  String get onboardingTitle => 'Read in your language';

  @override
  String get onboardingSubtitle =>
      'Choose your preferred language. You can change it anytime from Account.';

  @override
  String get english => 'English';

  @override
  String get bangla => 'বাংলা';

  @override
  String get continueLabel => 'Continue';

  @override
  String get home => 'Home';

  @override
  String get search => 'Search';

  @override
  String get library => 'Library';

  @override
  String get account => 'Account';

  @override
  String get browse => 'Browse';

  @override
  String get categories => 'Categories';

  @override
  String get freeBooks => 'Free Books';

  @override
  String get premium => 'Premium';

  @override
  String get newBooks => 'New Books';

  @override
  String get popularBooks => 'Popular Books';

  @override
  String get continueReading => 'Continue Reading';

  @override
  String get seeAll => 'See all';

  @override
  String get retry => 'Retry';

  @override
  String get cancel => 'Cancel';

  @override
  String get save => 'Save';

  @override
  String get delete => 'Delete';

  @override
  String get confirm => 'Confirm';

  @override
  String get loading => 'Loading...';

  @override
  String get offline => 'You are offline';

  @override
  String get errorGeneric => 'Something went wrong. Please try again.';

  @override
  String get emptyBooks => 'No books found';

  @override
  String get emptyLibrary => 'Your library is empty';

  @override
  String get searchHint => 'Search books, authors, topics';

  @override
  String get noResults => 'No results found';

  @override
  String get login => 'Log in';

  @override
  String get register => 'Create account';

  @override
  String get logout => 'Log out';

  @override
  String get phone => 'Phone number';

  @override
  String get email => 'Email';

  @override
  String get password => 'Password';

  @override
  String get confirmPassword => 'Confirm password';

  @override
  String get name => 'Full name';

  @override
  String get otp => '6-digit code';

  @override
  String get sendOtp => 'Send OTP';

  @override
  String get verify => 'Verify';

  @override
  String resendIn(int seconds) {
    return 'Resend in ${seconds}s';
  }

  @override
  String get forgotPassword => 'Forgot password?';

  @override
  String get resetPassword => 'Reset password';

  @override
  String get or => 'or';

  @override
  String get guest => 'Guest';

  @override
  String get loginRequired => 'Please log in to continue.';

  @override
  String get readNow => 'Read now';

  @override
  String get listen => 'Listen';

  @override
  String get download => 'Download offline';

  @override
  String get downloaded => 'Downloaded';

  @override
  String get removeDownload => 'Remove download';

  @override
  String get sample => 'Sample';

  @override
  String get buyNow => 'Buy now';

  @override
  String get includedInPremium => 'Included in Premium';

  @override
  String get free => 'Free';

  @override
  String pageCount(String count) {
    return '$count pages';
  }

  @override
  String ratingLabel(String rating) {
    return '$rating/5';
  }

  @override
  String get author => 'Author';

  @override
  String get description => 'Description';

  @override
  String get reviews => 'Reviews';

  @override
  String get writeReview => 'Write a review';

  @override
  String get addToWishlist => 'Add to wishlist';

  @override
  String get wishlist => 'Wishlist';

  @override
  String get report => 'Report a problem';

  @override
  String get share => 'Share';

  @override
  String get series => 'Series';

  @override
  String get myLibrary => 'My Library';

  @override
  String get owned => 'Purchased';

  @override
  String get completed => 'Completed';

  @override
  String readingProgress(String percent) {
    return '$percent% read';
  }

  @override
  String get readerAppNotice =>
      'Books purchased on the web appear in your library here. This app is a reader for your LearnVow library.';

  @override
  String get accountBalance => 'Account Balance';

  @override
  String get topUp => 'Top up';

  @override
  String get orders => 'Orders';

  @override
  String get subscriptions => 'Subscription';

  @override
  String get checkout => 'Checkout';

  @override
  String get payWithBalance => 'Pay with Account Balance';

  @override
  String get manualPayment => 'Manual payment';

  @override
  String get bkash => 'bKash';

  @override
  String get nagad => 'Nagad';

  @override
  String get trxId => 'Transaction ID (TrxID)';

  @override
  String get sendMoneyTo => 'Send money to';

  @override
  String get submitPayment => 'Submit payment';

  @override
  String get pendingVerification => 'Pending verification';

  @override
  String get fixTrxId => 'Fix TrxID';

  @override
  String get couponCode => 'Coupon code';

  @override
  String get applyCoupon => 'Apply coupon';

  @override
  String get giftBook => 'Send as gift';

  @override
  String get redeemGift => 'Redeem gift';

  @override
  String get printOrder => 'Order print copy';

  @override
  String get printPdf => 'Print-ready PDF';

  @override
  String get settings => 'Settings';

  @override
  String get language => 'Language';

  @override
  String get theme => 'Appearance';

  @override
  String get light => 'Light';

  @override
  String get dark => 'Dark';

  @override
  String get system => 'System';

  @override
  String get bengaliNumerals => 'Bengali numerals';

  @override
  String get devices => 'Devices';

  @override
  String get manageDevices => 'Manage devices';

  @override
  String get support => 'Support';

  @override
  String get newTicket => 'New support ticket';

  @override
  String get subject => 'Subject';

  @override
  String get message => 'Message';

  @override
  String get reply => 'Reply';

  @override
  String get deleteAccount => 'Delete account';

  @override
  String get deleteAccountWarning =>
      'This permanently deactivates and anonymizes your account. This action cannot be undone.';

  @override
  String get typeDelete => 'Type DELETE to confirm';

  @override
  String get profile => 'Profile';

  @override
  String get editProfile => 'Edit profile';

  @override
  String get changePassword => 'Change password';

  @override
  String get currentPassword => 'Current password';

  @override
  String get newPassword => 'New password';

  @override
  String get notifications => 'Notifications';

  @override
  String get collections => 'Collections';

  @override
  String get newCollection => 'New collection';

  @override
  String get readingStats => 'Reading Stats';

  @override
  String get goals => 'Goals';

  @override
  String get vocabulary => 'Vocabulary';

  @override
  String get quiz => 'Flashcard quiz';

  @override
  String get referEarn => 'Refer & Earn';

  @override
  String get bookClubs => 'Book Clubs';

  @override
  String get authorStudio => 'Author Studio';

  @override
  String get earnings => 'Earnings';

  @override
  String get payouts => 'Payouts';

  @override
  String get applyAuthor => 'Apply to become an author';

  @override
  String get applicationStatus => 'Application status';

  @override
  String get noInternet =>
      'No internet connection. Showing what is available offline.';

  @override
  String get serverError => 'Server is unavailable. Please try again later.';

  @override
  String get unauthorized => 'Your session has expired. Please log in again.';

  @override
  String get sessionExpired => 'Your session has expired. Please log in again.';

  @override
  String get deviceLimit =>
      'You have reached the 3-device limit. Remove a device to continue.';

  @override
  String get accountBlocked =>
      'Your account is not active. Please contact support.';

  @override
  String get verifyEmail => 'Verify email';

  @override
  String get verifyPhone => 'Verify phone';

  @override
  String get verifyEmailPrompt => 'Verify your email before making a purchase.';

  @override
  String get verifyPhonePrompt =>
      'Verify your phone number with SMS OTP before making a purchase.';

  @override
  String get verificationCode => 'Verification code';

  @override
  String get resendCode => 'Resend code';

  @override
  String get noAds => 'Ad-free reading';

  @override
  String get premiumTitle => 'LearnVow Premium';

  @override
  String get premiumSubtitle => 'Unlimited access to Premium books, ad-free.';

  @override
  String get startFreeTrial => 'Start 7-day free trial';

  @override
  String get renew => 'Renew';

  @override
  String get cancelSubscription => 'Cancel subscription';

  @override
  String get autoRenew => 'Auto-renew from Account Balance';

  @override
  String get orderDetails => 'Order details';

  @override
  String get invoice => 'Invoice';

  @override
  String get addedToLibrary => 'Added to your library';

  @override
  String get removed => 'Removed';

  @override
  String get success => 'Success';

  @override
  String get done => 'Done';

  @override
  String get close => 'Close';

  @override
  String get open => 'Open';

  @override
  String get bookNotFound => 'Book not found';

  @override
  String get featureUnavailable => 'This feature is not available right now.';

  @override
  String get downloadStarted => 'Download started';

  @override
  String get downloadReady => 'Download complete';

  @override
  String get premiumOfflineLocked =>
      'This Premium download is locked because your Premium plan has expired.';

  @override
  String syncPending(int count) {
    return '$count changes waiting to sync';
  }

  @override
  String get synced => 'All changes synced';

  @override
  String get sleepTimer => 'Sleep timer';

  @override
  String get speed => 'Speed';

  @override
  String get chapters => 'Chapters';

  @override
  String get noChapters => 'No audio chapters available';

  @override
  String get version => 'Version';

  @override
  String get audio => 'Audiobook';

  @override
  String get skipBack => 'Back 15s';

  @override
  String get skipForward => 'Forward 15s';

  @override
  String get play => 'Play';

  @override
  String get pause => 'Pause';

  @override
  String get resume => 'Resume';

  @override
  String get minutes => 'minutes';

  @override
  String get days => 'days';

  @override
  String get availableBalance => 'Available balance';

  @override
  String get requestPayout => 'Request payout';

  @override
  String get minimumPayout => 'Minimum payout';

  @override
  String get amount => 'Amount';

  @override
  String get enterTrx => 'Enter TrxID';

  @override
  String get senderNumber => 'Sender number (optional)';

  @override
  String get paymentAccounts => 'Payment accounts';

  @override
  String get copy => 'Copy';

  @override
  String get copied => 'Copied';

  @override
  String get offlineLibrary => 'Offline Library';

  @override
  String get notebook => 'Notebook';

  @override
  String get dictionary => 'Dictionary';

  @override
  String get bookmarks => 'Bookmarks';

  @override
  String get highlights => 'Highlights';

  @override
  String get notes => 'Notes';

  @override
  String get lookupWord => 'Look up a word';

  @override
  String get noDefinitions => 'No definition found';

  @override
  String get playFlavorTitle => 'LearnVow Reader';

  @override
  String get playFlavorBody =>
      'Buy books and Premium on the LearnVow website. Anything already in your library can be read or listened to here.';

  @override
  String get orderSummary => 'Order summary';

  @override
  String get total => 'Total';

  @override
  String get subtotal => 'Subtotal';

  @override
  String get discount => 'Discount';

  @override
  String get paymentMethod => 'Payment method';

  @override
  String get selectPayment => 'Select payment method';

  @override
  String get cod => 'Cash on delivery';

  @override
  String get shippingName => 'Recipient name';

  @override
  String get shippingPhone => 'Phone number';

  @override
  String get shippingAddress => 'Delivery address';

  @override
  String get shippingCity => 'City';

  @override
  String get quantity => 'Quantity';

  @override
  String get placeOrder => 'Place order';

  @override
  String get statusLabel => 'Status';

  @override
  String get planLabel => 'Plan';

  @override
  String get roleLabel => 'Role';

  @override
  String get notificationEmpty => 'No notifications yet';

  @override
  String get addToCollection => 'Add to collection';

  @override
  String get remove => 'Remove';

  @override
  String get edit => 'Edit';

  @override
  String get create => 'Create';

  @override
  String get submit => 'Submit';

  @override
  String get revoke => 'Revoke';

  @override
  String get currentDevice => 'This device';

  @override
  String get twoFactor => 'Verification';

  @override
  String get unavailableOffline => 'This feature needs an internet connection.';

  @override
  String get offlineDownloadUnavailable =>
      'Offline copy is not available for this book.';

  @override
  String get changesSaved => 'Changes saved';

  @override
  String get enterValidValue => 'Please enter a valid value.';

  @override
  String get selectBook => 'Select a book';

  @override
  String get reason => 'Reason';

  @override
  String get details => 'Details';

  @override
  String get monthly => 'month';

  @override
  String get evidenceUrl => 'Evidence URL (optional)';
}
