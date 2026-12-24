import 'dart:io';
import 'dart:typed_data';

import 'package:flutter_test/flutter_test.dart';

/// Every font declared in pubspec.yaml must actually be a font.
///
/// Four of these files once shipped as GitHub HTML error pages saved with a `.ttf`
/// extension — a blob URL fetched instead of the raw one. They were 220 KB each, they were
/// committed, and they went out in every APK. Nothing failed: Flutter silently moved on to
/// the next family in `fontFamilyFallback`, so the English UI simply was not Inter and
/// nobody could see why. `flutter analyze`, the widget tests and the release build stayed
/// green throughout.
///
/// A font is a binary blob, so the only honest check is the file's own header. See
/// `tool/fonts/README.md` for where each one comes from and how to rebuild it.
void main() {
  // The sfntVersion a font file opens with.
  const trueType = [0x00, 0x01, 0x00, 0x00]; // TrueType outlines
  const openType = [0x4F, 0x54, 0x54, 0x4F]; // 'OTTO' — CFF outlines
  const collection = [0x74, 0x74, 0x63, 0x66]; // 'ttcf'
  const appleTrueType = [0x74, 0x72, 0x75, 0x65]; // 'true'

  bool startsWith(Uint8List bytes, List<int> magic) {
    if (bytes.length < magic.length) return false;
    for (var i = 0; i < magic.length; i++) {
      if (bytes[i] != magic[i]) return false;
    }
    return true;
  }

  /// Reads the `- asset:` lines out of the pubspec font block. Deliberately not a YAML
  /// parse: the point is to assert on what ships, and a regex needs no new dependency.
  List<String> declaredFontAssets() {
    final pubspec = File('pubspec.yaml').readAsStringSync();

    return RegExp(r'^\s*-\s*asset:\s*(\S+\.(?:ttf|otf|ttc))\s*$', multiLine: true)
        .allMatches(pubspec)
        .map((match) => match.group(1)!)
        .toList();
  }

  test('pubspec declares every family the theme asks for', () {
    final assets = declaredFontAssets();

    // AppTheme names these four. An undeclared family is a silent fallback at runtime.
    for (final family in ['Inter', 'NotoSansBengali', 'NotoSerifBengali', 'JetBrainsMono']) {
      expect(
        assets.any((asset) => asset.contains(family)),
        isTrue,
        reason: '$family is used by AppTheme but no weight of it is declared in pubspec.yaml',
      );
    }
  });

  test('every declared font file exists and has a real sfnt header', () {
    final assets = declaredFontAssets();
    expect(assets.length, greaterThanOrEqualTo(11), reason: 'fonts went missing from pubspec');

    for (final asset in assets) {
      final file = File(asset);
      expect(file.existsSync(), isTrue, reason: '$asset is declared in pubspec but missing');

      final bytes = file.readAsBytesSync();
      final isFont = startsWith(bytes, trueType) ||
          startsWith(bytes, openType) ||
          startsWith(bytes, collection) ||
          startsWith(bytes, appleTrueType);

      final head = bytes.take(4).map((b) => b.toRadixString(16).padLeft(2, '0')).join();
      expect(
        isFont,
        isTrue,
        reason: '$asset is not a font: it starts with 0x$head. A downloaded HTML error page '
            'saved as .ttf looks exactly like this — rebuild with tool/fonts/subset_fonts.sh.',
      );

      // A usable face carries outlines and layout tables. A truncated download could clear
      // the header check by luck, but not this.
      expect(
        bytes.length,
        greaterThan(8 * 1024),
        reason: '$asset is only ${bytes.length} bytes — too small to be a usable face',
      );
    }
  });

  test('the Inter licence travels with the font, as SIL OFL requires', () {
    final licence = File('assets/fonts/OFL-Inter.txt');
    expect(licence.existsSync(), isTrue, reason: 'assets/fonts/OFL-Inter.txt is missing');
    expect(licence.readAsStringSync(), contains('SIL OPEN FONT LICENSE'));
  });
}
