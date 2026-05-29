# Retrofit + Moshi reflection
-keepclassmembers,allowobfuscation class * {
    @com.squareup.moshi.* <methods>;
}
-keep @com.squareup.moshi.JsonQualifier @interface *
-keep class kotlin.Metadata { *; }
-dontwarn okhttp3.**
-dontwarn okio.**
-dontwarn retrofit2.**

# Keep API DTOs (reflective access from Moshi)
-keep class id.sch.masalwashliyahstabat.exambrowser.api.model.** { *; }
