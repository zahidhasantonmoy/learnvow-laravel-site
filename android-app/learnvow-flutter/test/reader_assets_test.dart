import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// The offline reader is a local HTTP server serving `assets/reader/*` into a
/// WebView, so those files ARE the offline reading engine. `epub.min.js` once
/// shipped containing the eighteen bytes "resource not found" — a failed CDN
/// download that got committed — which left `ePub` undefined and broke offline
/// reading entirely while every other test still passed. These guards fail the
/// build rather than let a placeholder reach a reader again.
void main() {
  const readerAssets = 'assets/reader';

  test('bundled offline reader assets are real files, not fetch placeholders', () {
    const placeholders = [
      'resource not found',
      'not found',
      '404',
      '<!DOCTYPE html>', // an error page saved over a script
    ];

    for (final name in ['epub.min.js', 'jszip.min.js', 'reader.js', 'index.html']) {
      final file = File('$readerAssets/$name');
      expect(file.existsSync(), isTrue, reason: '$name is missing from the reader bundle');

      final contents = file.readAsStringSync();
      expect(
        contents.length,
        greaterThan(2048),
        reason: '$name is only ${contents.length} bytes — far too small to be the real file',
      );

      if (name.endsWith('.js')) {
        for (final placeholder in placeholders) {
          expect(
            contents.trimLeft().toLowerCase().startsWith(placeholder.toLowerCase()),
            isFalse,
            reason: '$name starts with "$placeholder" — it is an error response, not JavaScript',
          );
        }
      }
    }
  });

  test('epub.js exposes the window.ePub global the offline reader calls', () {
    final epub = File('$readerAssets/epub.min.js').readAsStringSync();

    // The UMD wrapper ends in `t.ePub=e(t.JSZip)` for a plain <script> tag.
    expect(epub, contains('ePub'));
    expect(epub, contains('JSZip'));
    expect(
      File('$readerAssets/reader.js').readAsStringSync(),
      contains('ePub('),
      reason: 'reader.js must still be the consumer of the ePub global',
    );
  });

  test('index.html loads JSZip before epub.js, which depends on it', () {
    final html = File('$readerAssets/index.html').readAsStringSync();
    final jszipAt = html.indexOf('jszip.min.js');
    final epubAt = html.indexOf('epub.min.js');

    expect(jszipAt, greaterThanOrEqualTo(0));
    expect(epubAt, greaterThanOrEqualTo(0));
    expect(
      jszipAt,
      lessThan(epubAt),
      reason: 'epub.js reads window.JSZip at load time, so JSZip must come first',
    );
  });
}
