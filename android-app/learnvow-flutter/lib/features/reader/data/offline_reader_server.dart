import 'dart:convert';
import 'dart:io';
import 'dart:math';

import 'package:flutter/services.dart';

class OfflineReaderServer {
  OfflineReaderServer({
    Future<List<int>> Function(String asset)? assetLoader,
    Random? random,
  })  : _assetLoader = assetLoader ?? _defaultAssetLoader,
        _random = random ?? Random.secure();

  final Future<List<int>> Function(String asset) _assetLoader;
  final Random _random;
  HttpServer? _server;
  String? _token;
  String? _bookPath;

  bool get isRunning => _server != null;

  static Future<List<int>> _defaultAssetLoader(String asset) async {
    final data = await rootBundle.load(asset);
    return data.buffer.asUint8List(data.offsetInBytes, data.lengthInBytes);
  }

  Future<String> start({required String bookFilePath}) async {
    await close();
    final file = File(bookFilePath);
    if (!await file.exists()) {
      throw StateError('Offline book file is missing.');
    }
    _bookPath = file.path;
    _token = _generateToken();
    _server = await HttpServer.bind(InternetAddress.loopbackIPv4, 0, shared: false);
    _server!.listen(_handleRequest, onError: (_) {});
    final base = 'http://127.0.0.1:${_server!.port}/$_token';
    return '$base/index.html';
  }

  String _generateToken() {
    final bytes = List<int>.generate(24, (_) => _random.nextInt(256));
    final buffer = StringBuffer();
    for (final byte in bytes) {
      buffer.write(byte.toRadixString(16).padLeft(2, '0'));
    }
    return buffer.toString();
  }

  Future<void> _handleRequest(HttpRequest request) async {
    try {
      if (request.method != 'GET' && request.method != 'HEAD') {
        await _reject(request, HttpStatus.methodNotAllowed);
        return;
      }
      final rawPath = request.uri.path;
      if (rawPath.contains('..') || rawPath.contains(r'\') || !rawPath.startsWith('/$_token/')) {
        await _reject(request, HttpStatus.forbidden);
        return;
      }
      final relative = rawPath.substring('/$_token/'.length);
      final String? asset;
      String contentType = 'application/octet-stream';
      switch (relative) {
        case 'index.html':
        case '':
          asset = 'assets/reader/index.html';
          contentType = 'text/html; charset=utf-8';
        case 'epub.min.js':
          asset = 'assets/reader/epub.min.js';
          contentType = 'application/javascript; charset=utf-8';
        case 'jszip.min.js':
          asset = 'assets/reader/jszip.min.js';
          contentType = 'application/javascript; charset=utf-8';
        case 'reader.js':
          asset = 'assets/reader/reader.js';
          contentType = 'application/javascript; charset=utf-8';
        case 'book.epub':
          asset = null;
          contentType = 'application/epub+zip';
        case 'fonts/NotoSerifBengali-Regular.ttf':
          asset = 'assets/fonts/NotoSerifBengali-Regular.ttf';
          contentType = 'font/ttf';
        case 'fonts/NotoSerifBengali-Bold.ttf':
          asset = 'assets/fonts/NotoSerifBengali-Bold.ttf';
          contentType = 'font/ttf';
        case 'fonts/NotoSansBengali-Regular.ttf':
          asset = 'assets/fonts/NotoSansBengali-Regular.ttf';
          contentType = 'font/ttf';
        default:
          await _reject(request, HttpStatus.notFound);
          return;
      }

      late Uint8List bytes;
      if (relative == 'book.epub') {
        final path = _bookPath;
        if (path == null) {
          await _reject(request, HttpStatus.notFound);
          return;
        }
        bytes = await File(path).readAsBytes();
      } else {
        final loaded = await _assetLoader(asset!);
        bytes = loaded is Uint8List ? loaded : Uint8List.fromList(loaded);
      }

      request.response.statusCode = HttpStatus.ok;
      request.response.headers.set('Content-Type', contentType);
      request.response.headers.set('Content-Length', bytes.length.toString());
      request.response.headers.set('Cache-Control', 'no-store');
      request.response.headers.set('X-Content-Type-Options', 'nosniff');
      request.response.headers.set(
        'Content-Security-Policy',
        "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' data: blob:; connect-src 'self'",
      );
      if (request.method == 'GET') {
        request.response.add(bytes);
      }
      await request.response.close();
    } catch (_) {
      await _reject(request, HttpStatus.internalServerError);
    }
  }

  Future<void> _reject(HttpRequest request, int status) async {
    try {
      request.response.statusCode = status;
      request.response.headers.set('Cache-Control', 'no-store');
      request.response.write(jsonEncode({'error': status}));
      await request.response.close();
    } catch (_) {
      // Response may already be closed by the client.
    }
  }

  Future<void> close() async {
    final server = _server;
    _server = null;
    _token = null;
    _bookPath = null;
    if (server != null) {
      await server.close(force: true);
    }
  }
}
