import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

final connectivityProvider = StreamProvider<List<ConnectivityResult>>((ref) {
  return Connectivity().onConnectivityChanged;
});

bool isOfflineResults(List<ConnectivityResult>? results) {
  if (results == null) return false;
  return results.isEmpty || results.every((result) => result == ConnectivityResult.none);
}
