package com.learnvow.gateway.ui.theme

import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.graphics.Color

val PaperBg = Color(0xFFFDF8EE)
val CardSurface = Color(0xFFFFFFFF)
val SoftBorder = Color(0xFFE5DCC8)
val ForestGreen = Color(0xFF1B5E3B)
val ForestGreenSoft = Color(0xFFE8F5EE)
val DeepNavy = Color(0xFF14304A)
val WarmAmber = Color(0xFFD97706)
val AmberSoft = Color(0xFFFEF3C7)
val DangerRed = Color(0xFFB91C1C)
val DangerSoft = Color(0xFFFEE2E2)
val MutedText = Color(0xFF5C6B73)

private val LearnVowColorScheme = lightColorScheme(
    primary = ForestGreen,
    onPrimary = Color.White,
    primaryContainer = ForestGreenSoft,
    onPrimaryContainer = ForestGreen,
    secondary = DeepNavy,
    onSecondary = Color.White,
    tertiary = WarmAmber,
    onTertiary = Color.White,
    background = PaperBg,
    onBackground = DeepNavy,
    surface = CardSurface,
    onSurface = DeepNavy,
    surfaceVariant = Color(0xFFF4EFE4),
    onSurfaceVariant = MutedText,
    outline = SoftBorder,
    error = DangerRed,
    errorContainer = DangerSoft,
)

@Composable
fun LearnVowGatewayTheme(content: @Composable () -> Unit) {
    MaterialTheme(
        colorScheme = LearnVowColorScheme,
        content = content
    )
}
