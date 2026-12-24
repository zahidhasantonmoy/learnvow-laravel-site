import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../config/app_config.dart';
import '../storage/app_settings.dart';
import '../storage/device_id_service.dart';
import '../storage/key_value_store.dart';
import '../storage/secure_storage.dart';
import 'api_exception.dart';

final deviceIdServiceProvider = Provider<DeviceIdService>(
  (ref) => DeviceIdService(ref.watch(keyValueStoreProvider)),
);

final appConfigProvider = Provider<AppConfig>((ref) => AppConfig.fromEnvironment());

final apiClientProvider = Provider<ApiClient>((ref) {
  final client = ApiClient(
    baseUrl: ref.watch(appConfigProvider).apiBaseUrl,
    store: ref.watch(keyValueStoreProvider),
    deviceService: ref.watch(deviceIdServiceProvider),
    localeProvider: () => ref.read(settingsProvider).locale,
  );
  return client;
});

class ApiClient {
  ApiClient({
    required String baseUrl,
    required KeyValueStore store,
    required DeviceIdService deviceService,
    required String Function() localeProvider,
    Dio? dio,
  })  : _store = store,
        _deviceService = deviceService,
        _localeProvider = localeProvider,
        _dio = dio ??
            Dio(
              BaseOptions(
                baseUrl: baseUrl,
                connectTimeout: const Duration(seconds: 20),
                receiveTimeout: const Duration(seconds: 45),
                sendTimeout: const Duration(seconds: 20),
                headers: const {
                  'Accept': 'application/json',
                  'Content-Type': 'application/json',
                },
                validateStatus: (status) => status != null && status < 400,
              ),
            ) {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final identity = await _deviceService.getIdentity();
          final token = await _store.read(StorageKeys.token);
          options.headers['X-Device-Id'] = identity.deviceId;
          options.headers['X-Device-Name'] = identity.deviceName;
          options.headers['X-Device-Platform'] = DeviceIdentity.platform;
          options.headers['Accept-Language'] = _localeProvider();
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          if (kDebugMode) {
            // Paths only; never log headers, tokens or payment payloads.
            debugPrint('API ${options.method} ${options.path}');
          }
          handler.next(options);
        },
        onError: (error, handler) async {
          final status = error.response?.statusCode;
          final path = error.requestOptions.path;
          if (status == 401 && !path.startsWith('/auth/')) {
            await _store.delete(StorageKeys.token);
            onUnauthorized?.call();
          }
          handler.next(error);
        },
      ),
    );
  }

  final Dio _dio;
  final KeyValueStore _store;
  final DeviceIdService _deviceService;
  final String Function() _localeProvider;
  void Function()? onUnauthorized;

  String get baseUrl => _dio.options.baseUrl;

  Future<Response<dynamic>> get(
    String path, {
    Map<String, dynamic>? query,
    Options? options,
  }) =>
      _guard(() => _dio.get(path, queryParameters: query, options: options));

  Future<Response<dynamic>> post(
    String path, {
    Object? data,
    Map<String, dynamic>? query,
    Options? options,
  }) =>
      _guard(() => _dio.post(path, data: data, queryParameters: query, options: options));

  Future<Response<dynamic>> put(String path, {Object? data}) =>
      _guard(() => _dio.put(path, data: data));

  Future<Response<dynamic>> patch(String path, {Object? data}) =>
      _guard(() => _dio.patch(path, data: data));

  Future<Response<dynamic>> delete(String path, {Object? data}) =>
      _guard(() => _dio.delete(path, data: data));

  Future<Response<List<int>>> downloadBytes(String path, {Map<String, dynamic>? query}) async {
    try {
      final response = await _dio.get<List<int>>(
        path,
        queryParameters: query,
        options: Options(responseType: ResponseType.bytes),
      );
      return response;
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    }
  }

  Future<Response<dynamic>> _guard(Future<Response<dynamic>> Function() call) async {
    try {
      return await call();
    } on DioException catch (error) {
      throw ApiException.fromDio(error);
    } on TimeoutException {
      throw ApiException(
        message: 'The request timed out. Please try again.',
        errorCode: 'timeout',
        isNetwork: true,
      );
    }
  }
}

Map<String, dynamic> asMap(dynamic value) {
  if (value is Map<String, dynamic>) return value;
  if (value is Map) return Map<String, dynamic>.from(value);
  return <String, dynamic>{};
}

List<Map<String, dynamic>> asMapList(dynamic value) {
  if (value is List) {
    return value.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
  }
  return <Map<String, dynamic>>[];
}
