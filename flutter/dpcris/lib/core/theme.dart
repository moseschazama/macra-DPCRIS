import 'package:material_ui/material_ui.dart';

/// DPCRIS brand palette and shared theme.
///
/// The identity is deliberately restrained: navy navigation and primary
/// actions, teal for emphasis, light working surfaces.
abstract final class Dp {
  static const navy = Color(0xFF102A43);
  static const navyDeep = Color(0xFF0B1F33);
  static const teal = Color(0xFF087E8B);
  static const tealSoft = Color(0xFFE4F1F2);
  static const surface = Color(0xFFF2F5F8);
  static const ink = Color(0xFF1B2733);
  static const muted = Color(0xFF5F6E7D);
  static const line = Color(0xFFDDE4EB);
  static const success = Color(0xFF1E7A4A);
  static const successSoft = Color(0xFFE5F3EB);
  static const warning = Color(0xFF8A5A00);
  static const warningSoft = Color(0xFFFDF1DC);
  static const danger = Color(0xFFB3261E);
  static const dangerSoft = Color(0xFFFBE9E7);
  static const info = Color(0xFF155E9B);
  static const infoSoft = Color(0xFFE7F0F8);

  static const radius = 12.0;
  static const gap = 8.0;

  static ThemeData theme() {
    final base = ThemeData(useMaterial3: true);

    final scheme = ColorScheme.fromSeed(
      seedColor: teal,
      primary: navy,
      onPrimary: Colors.white,
      secondary: teal,
      onSecondary: Colors.white,
      surface: Colors.white,
      onSurface: ink,
      error: danger,
    );

    return base.copyWith(
      colorScheme: scheme,
      scaffoldBackgroundColor: surface,
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.white,
        foregroundColor: navy,
        elevation: 0,
        scrolledUnderElevation: 0.5,
        centerTitle: false,
        titleTextStyle: TextStyle(
          fontSize: 18,
          fontWeight: FontWeight.w700,
          color: navy,
          letterSpacing: -0.2,
        ),
      ),
      textTheme: base.textTheme.apply(bodyColor: ink, displayColor: navy),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: line),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: line),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: teal, width: 1.6),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(10),
          borderSide: const BorderSide(color: danger),
        ),
        labelStyle: const TextStyle(color: muted, fontSize: 14),
        hintStyle: const TextStyle(color: muted, fontSize: 14),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: navy,
          foregroundColor: Colors.white,
          minimumSize: const Size(0, 48),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: navy,
          minimumSize: const Size(0, 48),
          side: const BorderSide(color: line),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
          textStyle: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600),
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: teal,
          textStyle: const TextStyle(fontWeight: FontWeight.w600),
        ),
      ),
      snackBarTheme: const SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: navy,
        contentTextStyle: TextStyle(color: Colors.white),
      ),
      dividerTheme: const DividerThemeData(color: line, thickness: 1, space: 24),
      bottomNavigationBarTheme: const BottomNavigationBarThemeData(
        backgroundColor: Colors.white,
        selectedItemColor: navy,
        unselectedItemColor: muted,
        type: BottomNavigationBarType.fixed,
        showUnselectedLabels: true,
        elevation: 8,
      ),
    );
  }
}
