import 'package:flutter_riverpod/flutter_riverpod.dart';

final dataRefreshProvider = NotifierProvider<DataRefreshController, int>(
  DataRefreshController.new,
);

class DataRefreshController extends Notifier<int> {
  @override
  int build() => 0;

  void bump() => state = state + 1;
}
