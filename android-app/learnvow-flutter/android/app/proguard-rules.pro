# Flutter / plugins
-keep class io.flutter.** { *; }
-keep class io.flutter.plugins.** { *; }
-dontwarn io.flutter.embedding.**

# audio_service / just_audio
-keep class com.ryanheise.audioservice.** { *; }
-keep class com.ryanheise.just_audio.** { *; }
-keep class androidx.media3.** { *; }

# Firebase Messaging (optional dependency)
-keep class com.google.firebase.** { *; }
-dontwarn com.google.firebase.**

# Play Core / deferred components referenced by Flutter embedding
-dontwarn com.google.android.play.core.**
