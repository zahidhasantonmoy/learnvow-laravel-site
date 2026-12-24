enum AppFlavor { play, direct }

class AppConfig {
  const AppConfig({
    required this.apiBaseUrl,
    required this.flavor,
    required this.enableInAppPayment,
    required this.updateUrl,
  }) : assert(
          (flavor == AppFlavor.direct) == enableInAppPayment,
          'ENABLE_IN_APP_PAYMENT must match APP_FLAVOR',
        );

  final String apiBaseUrl;
  final AppFlavor flavor;
  final bool enableInAppPayment;
  final String updateUrl;

  static const String productionApiBaseUrl = 'https://vynixcore.top/api/v1';
  static const String defaultUpdateUrl =
      'https://play.google.com/store/apps/details?id=com.learnvow.app';

  factory AppConfig.fromEnvironment() {
    const baseUrl = String.fromEnvironment(
      'API_BASE_URL',
      defaultValue: productionApiBaseUrl,
    );
    const flavorName = String.fromEnvironment('APP_FLAVOR', defaultValue: 'play');
    const inAppPayment = bool.fromEnvironment(
      'ENABLE_IN_APP_PAYMENT',
      defaultValue: false,
    );
    const updateUrl = String.fromEnvironment(
      'UPDATE_URL',
      defaultValue: defaultUpdateUrl,
    );

    final flavor = flavorName.toLowerCase() == 'direct'
        ? AppFlavor.direct
        : AppFlavor.play;

    return AppConfig(
      apiBaseUrl: baseUrl,
      flavor: flavor,
      enableInAppPayment: inAppPayment,
      updateUrl: updateUrl,
    ).normalized();
  }

  AppConfig normalized() {
    final direct = flavor == AppFlavor.direct;
    return AppConfig(
      apiBaseUrl: apiBaseUrl.replaceAll(RegExp(r'/+$'), ''),
      flavor: flavor,
      enableInAppPayment: direct,
      updateUrl: updateUrl,
    );
  }

  bool get isDirect => flavor == AppFlavor.direct && enableInAppPayment;
  bool get isPlay => !isDirect;
}
