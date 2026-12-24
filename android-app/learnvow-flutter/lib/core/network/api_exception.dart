import 'package:dio/dio.dart';

class ApiException implements Exception {
  ApiException({
    required this.message,
    this.statusCode,
    this.errorCode,
    this.errors = const {},
    this.retryAfter,
    this.requiresEmailVerification = false,
    this.requiresPhoneVerification = false,
    this.isNetwork = false,
  });

  final String message;
  final int? statusCode;
  final String? errorCode;
  final Map<String, List<String>> errors;
  final int? retryAfter;
  final bool requiresEmailVerification;
  final bool requiresPhoneVerification;
  final bool isNetwork;

  String? firstError(String field) {
    final list = errors[field];
    if (list == null || list.isEmpty) return null;
    return list.first;
  }

  bool get isUnauthorized => statusCode == 401;
  bool get isDeviceLimit => errorCode == 'device_limit_exceeded';
  bool get isVerifiedPurchase =>
      requiresEmailVerification || requiresPhoneVerification;

  factory ApiException.fromDio(DioException error) {
    final response = error.response;
    if (response == null) {
      return ApiException(
        message: 'Network unavailable. Check your connection and try again.',
        errorCode: 'network_error',
        isNetwork: true,
      );
    }

    final status = response.statusCode;
    final data = response.data;
    var message = 'Request failed. Please try again.';
    String? code;
    var errors = <String, List<String>>{};
    int? retryAfter;
    var requiresEmail = false;
    var requiresPhone = false;

    if (data is Map) {
      final rawMessage = data['message'];
      if (rawMessage is String && rawMessage.trim().isNotEmpty) {
        message = rawMessage;
      }
      final rawCode = data['error'] ?? data['code'];
      if (rawCode is String) code = rawCode;
      requiresEmail = data['requires_email_verification'] == true;
      requiresPhone = data['requires_phone_verification'] == true;
      final rawRetry = data['retry_after'];
      if (rawRetry is num) {
        retryAfter = rawRetry.toInt();
      }
      final rawErrors = data['errors'];
      if (rawErrors is Map) {
        for (final entry in rawErrors.entries) {
          final value = entry.value;
          if (value is List) {
            errors[entry.key.toString()] =
                value.map((item) => item.toString()).toList();
          } else if (value != null) {
            errors[entry.key.toString()] = [value.toString()];
          }
        }
      }
    }

    retryAfter ??= int.tryParse(response.headers.value('retry-after') ?? '');

    if (status == 422 && errors.containsKey('device_id')) {
      code ??= 'device_id_required';
    }
    if (requiresEmail) code ??= 'requires_email_verification';
    if (requiresPhone) code ??= 'requires_phone_verification';

    return ApiException(
      message: message,
      statusCode: status,
      errorCode: code,
      errors: errors,
      retryAfter: retryAfter,
      requiresEmailVerification: requiresEmail,
      requiresPhoneVerification: requiresPhone,
    );
  }

  @override
  String toString() => 'ApiException($statusCode, $errorCode): $message';
}

class ApiResult<T> {
  const ApiResult({required this.data, this.meta = const {}});

  final T data;
  final Map<String, dynamic> meta;
}
