import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../network/api_client.dart';

final healthProvider = FutureProvider<AppHealth>((ref) async {
  final api = ref.watch(apiClientProvider);
  final response = await api.get('/health');
  return AppHealth.fromJson(asMap(response.data));
});

class AppHealth {
  const AppHealth({
    this.status = 'ok',
    this.maintenanceMode = false,
    this.maintenanceMessageEn = '',
    this.maintenanceMessageBn = '',
    this.minAndroidVersion = '1.0.0',
    this.latestAndroidVersion = '1.0.0',
    this.updateUrl = 'https://play.google.com/store/apps/details?id=com.learnvow.app',
    this.features = const {},
  });

  final String status;
  final bool maintenanceMode;
  final String maintenanceMessageEn;
  final String maintenanceMessageBn;
  final String minAndroidVersion;
  final String latestAndroidVersion;
  final String updateUrl;
  final Map<String, bool> features;

  String maintenanceMessage(String locale) =>
      locale == 'bn' ? maintenanceMessageBn : maintenanceMessageEn;

  bool feature(String key, {bool fallback = true}) => features[key] ?? fallback;

  factory AppHealth.fromJson(Map<String, dynamic> json) {
    final rawFeatures = json['features'];
    final features = <String, bool>{};
    if (rawFeatures is Map) {
      for (final entry in rawFeatures.entries) {
        features[entry.key.toString()] = entry.value == true;
      }
    }
    return AppHealth(
      status: json['status']?.toString() ?? 'ok',
      maintenanceMode: json['maintenance_mode'] == true,
      maintenanceMessageEn: json['maintenance_message_en']?.toString() ?? '',
      maintenanceMessageBn: json['maintenance_message_bn']?.toString() ?? '',
      minAndroidVersion: json['min_android_version']?.toString() ?? '1.0.0',
      latestAndroidVersion: json['latest_android_version']?.toString() ?? '1.0.0',
      updateUrl: json['update_url']?.toString() ??
          'https://play.google.com/store/apps/details?id=com.learnvow.app',
      features: features,
    );
  }
}

int compareSemver(String a, String b) {
  List<int> parse(String value) {
    final cleaned = value.split('+').first.split('-').first;
    final parts = cleaned.split('.').map((part) => int.tryParse(part) ?? 0).toList();
    while (parts.length < 3) {
      parts.add(0);
    }
    return parts.take(3).toList();
  }

  final left = parse(a);
  final right = parse(b);
  for (var i = 0; i < 3; i++) {
    if (left[i] != right[i]) return left[i].compareTo(right[i]);
  }
  return 0;
}
