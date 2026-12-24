class NumeralPreference {
  static bool bengali = true;
}

class BnNumeral {
  static const List<String> _bnDigits = [
    '০',
    '১',
    '২',
    '৩',
    '৪',
    '৫',
    '৬',
    '৭',
    '৮',
    '৯',
  ];

  static String convert(Object? value) {
    final text = (value ?? '').toString();
    final buffer = StringBuffer();
    for (final rune in text.runes) {
      if (rune >= 48 && rune <= 57) {
        buffer.write(_bnDigits[rune - 48]);
      } else {
        buffer.writeCharCode(rune);
      }
    }
    return buffer.toString();
  }

  static String formatInt(int value, {bool bengali = true}) {
    final formatted = value.toString();
    return bengali ? convert(formatted) : formatted;
  }

  static String formatPercent(num value, {bool bengali = true}) {
    final rounded = value.round();
    final text = rounded.clamp(0, 100).toString();
    return bengali ? convert(text) : text;
  }

  static String ratio(Object numerator, Object denominator, {bool bengali = true}) {
    final text = '${numerator.toString()}/${denominator.toString()}';
    return bengali ? convert(text) : text;
  }
}
