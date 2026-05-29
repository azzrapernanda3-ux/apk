package id.sch.masalwashliyahstabat.exambrowser.log

import android.annotation.SuppressLint
import android.content.Context
import android.provider.Settings
import android.util.Log
import id.sch.masalwashliyahstabat.exambrowser.BuildConfig
import id.sch.masalwashliyahstabat.exambrowser.api.RetrofitClient
import id.sch.masalwashliyahstabat.exambrowser.api.model.LogViolationRequest
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs
import kotlinx.coroutines.CoroutineExceptionHandler
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.TimeZone

/**
 * Fire-and-forget violation logger. Best-effort: failures are logged but
 * don't bubble up to the UI. Use this for any anti-cheat signal that
 * needs to reach the manager dashboard.
 */
object ViolationLogger {

    private const val TAG = "ViolationLogger"

    private val handler = CoroutineExceptionHandler { _, t ->
        Log.w(TAG, "log failed", t)
    }
    private val scope = CoroutineScope(SupervisorJob() + Dispatchers.IO + handler)

    fun log(ctx: Context, type: String, detail: String? = null) {
        val req = LogViolationRequest(
            occurredAt = isoNow(),
            deviceId = deviceId(ctx),
            studentName = Prefs.studentName,
            studentId = Prefs.studentId,
            violationType = type,
            detail = detail,
            appVersion = BuildConfig.VERSION_NAME,
        )
        scope.launch {
            try {
                val resp = RetrofitClient.api.logViolation(req)
                if (!resp.ok) {
                    Log.w(TAG, "server rejected log: ${resp.error} ${resp.message}")
                }
            } catch (t: Throwable) {
                Log.w(TAG, "log network error", t)
            }
        }
    }

    @SuppressLint("HardwareIds")
    fun deviceId(ctx: Context): String {
        val androidId = Settings.Secure.getString(
            ctx.contentResolver,
            Settings.Secure.ANDROID_ID
        )
        return if (!androidId.isNullOrBlank()) {
            androidId
        } else {
            "unknown-${android.os.Build.MODEL}-${android.os.Build.ID}"
        }
    }

    private fun isoNow(): String {
        val fmt = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss'Z'", Locale.US)
        fmt.timeZone = TimeZone.getTimeZone("UTC")
        return fmt.format(Date())
    }
}
