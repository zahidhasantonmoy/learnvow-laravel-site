import 'bn_numeral.dart';

class MoneyFormatter {
  static const String symbol = '৳';

  /// Formats integer poisha without ever converting money to a floating value.
  static String formatPoisha(
    int poisha, {
    bool bengaliNumerals = false,
    bool showSymbol = true,
  }) {
    final negative = poisha < 0;
    final absolute = poisha.abs();
    final taka = absolute ~/ 100;
    final fraction = absolute % 100;
    final whole = bengaliNumerals ? BnNumeral.convert(taka) : taka.toString();
    final tail = fraction == 0
        ? ''
        : '.${(bengaliNumerals ? BnNumeral.convert(fraction.toString().padLeft(2, '0')) : fraction.toString().padLeft(2, '0'))}';
    final sign = negative ? '-' : '';
    final prefix = showSymbol ? symbol : '';
    return '$sign$prefix$whole$tail';
  }

  static String formatTakaFromString(
    String? formatted, {
    bool bengaliNumerals = false,
  }) {
    final raw = (formatted ?? '').trim();
    if (raw.isEmpty) return '';
    if (!bengaliNumerals) return raw;
    return BnNumeral.convert(raw);
  }
}
