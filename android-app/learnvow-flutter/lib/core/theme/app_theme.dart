import 'package:flutter/material.dart';

import 'app_colors.dart';

class AppTheme {
  static const String uiFont = 'Inter';
  static const String bengaliFont = 'NotoSansBengali';
  static const String readingFont = 'NotoSerifBengali';
  static const String monoFont = 'JetBrainsMono';

  static ThemeData light() {
    const scheme = ColorScheme(
      brightness: Brightness.light,
      primary: AppColors.primary,
      onPrimary: Colors.white,
      secondary: AppColors.secondary,
      onSecondary: Colors.white,
      error: AppColors.error,
      onError: Colors.white,
      surface: AppColors.surface,
      onSurface: AppColors.ink,
      surfaceContainerHighest: AppColors.mist,
      outline: AppColors.border,
      outlineVariant: AppColors.border,
      shadow: Color(0x140F5C73),
      scrim: Color(0x66000000),
      inverseSurface: AppColors.ink,
      onInverseSurface: Colors.white,
      inversePrimary: AppColors.darkPrimary,
      primaryContainer: AppColors.primarySoft,
      onPrimaryContainer: AppColors.onPrimarySoft,
      secondaryContainer: AppColors.secondarySoft,
      onSecondaryContainer: AppColors.onSecondarySoft,
      tertiary: AppColors.info,
      onTertiary: Colors.white,
      tertiaryContainer: AppColors.infoBg,
      onTertiaryContainer: AppColors.info,
      surfaceTint: Colors.transparent,
    );

    return _build(
      scheme: scheme,
      scaffold: AppColors.canvas,
      card: AppColors.surface,
      input: AppColors.mist,
      hint: AppColors.inkMuted,
      divider: AppColors.border,
    );
  }

  static ThemeData dark() {
    const scheme = ColorScheme(
      brightness: Brightness.dark,
      primary: AppColors.darkPrimary,
      onPrimary: AppColors.darkOnPrimary,
      secondary: AppColors.darkSecondary,
      onSecondary: AppColors.darkOnPrimary,
      error: Color(0xFFF87171),
      onError: Color(0xFF3E1519),
      surface: AppColors.darkSurface,
      onSurface: AppColors.darkInk,
      surfaceContainerHighest: AppColors.darkMist,
      outline: AppColors.darkBorder,
      outlineVariant: AppColors.darkBorder,
      shadow: Color(0xFF000000),
      scrim: Color(0x99000000),
      inverseSurface: AppColors.darkInk,
      onInverseSurface: AppColors.darkCanvas,
      inversePrimary: AppColors.primary,
      primaryContainer: AppColors.darkPrimarySoft,
      onPrimaryContainer: AppColors.darkInk,
      secondaryContainer: AppColors.darkSecondarySoft,
      onSecondaryContainer: AppColors.darkInk,
      tertiary: Color(0xFF38BDF8),
      onTertiary: AppColors.darkOnPrimary,
      tertiaryContainer: Color(0xFF0E2D44),
      onTertiaryContainer: Color(0xFF38BDF8),
      surfaceTint: Colors.transparent,
    );

    return _build(
      scheme: scheme,
      scaffold: AppColors.darkCanvas,
      card: AppColors.darkSurface,
      input: AppColors.darkMist,
      hint: AppColors.darkInkMuted,
      divider: AppColors.darkBorder,
    );
  }

  static ThemeData _build({
    required ColorScheme scheme,
    required Color scaffold,
    required Color card,
    required Color input,
    required Color hint,
    required Color divider,
  }) {
    final base = ThemeData(
      useMaterial3: true,
      brightness: scheme.brightness,
      colorScheme: scheme,
      scaffoldBackgroundColor: scaffold,
      fontFamily: uiFont,
      fontFamilyFallback: const [bengaliFont, 'sans-serif'],
      visualDensity: VisualDensity.standard,
      materialTapTargetSize: MaterialTapTargetSize.padded,
    );

    final text = base.textTheme
        .apply(bodyColor: scheme.onSurface, displayColor: scheme.onSurface)
        .copyWith(
          headlineLarge: base.textTheme.headlineLarge?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontWeight: FontWeight.w700,
            fontSize: 26,
            height: 1.3,
          ),
          headlineMedium: base.textTheme.headlineMedium?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontWeight: FontWeight.w600,
            fontSize: 20,
            height: 1.35,
          ),
          titleLarge: base.textTheme.titleLarge?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontWeight: FontWeight.w600,
            fontSize: 18,
            height: 1.4,
          ),
          titleMedium: base.textTheme.titleMedium?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontWeight: FontWeight.w600,
            fontSize: 16,
            height: 1.4,
          ),
          bodyLarge: base.textTheme.bodyLarge?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontSize: 16,
            height: 1.6,
          ),
          bodyMedium: base.textTheme.bodyMedium?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontSize: 15,
            height: 1.55,
          ),
          bodySmall: base.textTheme.bodySmall?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontSize: 13,
            height: 1.45,
            color: hint,
          ),
          labelLarge: base.textTheme.labelLarge?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontWeight: FontWeight.w600,
            fontSize: 14,
            height: 1.45,
          ),
          labelMedium: base.textTheme.labelMedium?.copyWith(
            fontFamily: uiFont,
            fontFamilyFallback: const [bengaliFont],
            fontWeight: FontWeight.w600,
            fontSize: 13,
          ),
        );

    return base.copyWith(
      textTheme: text,
      dividerColor: divider,
      cardTheme: CardThemeData(
        color: card,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(14),
          side: BorderSide(color: divider),
        ),
      ),
      appBarTheme: AppBarTheme(
        backgroundColor: card,
        foregroundColor: scheme.onSurface,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: text.titleLarge,
        shape: Border(bottom: BorderSide(color: divider)),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: input,
        hintStyle: text.bodyMedium?.copyWith(color: hint),
        labelStyle: text.bodyMedium?.copyWith(color: hint),
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: divider),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: divider),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: scheme.primary, width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: BorderSide(color: scheme.error),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: scheme.primary,
          foregroundColor: scheme.onPrimary,
          minimumSize: const Size(48, 48),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
          shape: const StadiumBorder(),
          textStyle: text.labelLarge,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: scheme.primary,
          minimumSize: const Size(48, 48),
          padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
          side: BorderSide(color: scheme.primary),
          shape: const StadiumBorder(),
          textStyle: text.labelLarge,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: scheme.primary,
          minimumSize: const Size(44, 44),
          textStyle: text.labelLarge,
        ),
      ),
      chipTheme: base.chipTheme.copyWith(
        backgroundColor: input,
        selectedColor: scheme.primaryContainer,
        labelStyle: text.labelMedium,
        side: BorderSide(color: divider),
        shape: const StadiumBorder(),
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: card,
        indicatorColor: scheme.primaryContainer,
        elevation: 0,
        height: 68,
        labelTextStyle: WidgetStatePropertyAll(text.labelMedium),
      ),
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: card,
        showDragHandle: true,
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
        ),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: card,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: scheme.inverseSurface,
        contentTextStyle: text.bodyMedium?.copyWith(color: scheme.onInverseSurface),
      ),
      progressIndicatorTheme: ProgressIndicatorThemeData(
        color: scheme.primary,
        linearTrackColor: input,
      ),
      listTileTheme: ListTileThemeData(
        iconColor: scheme.primary,
        textColor: scheme.onSurface,
        minVerticalPadding: 10,
      ),
    );
  }
}
