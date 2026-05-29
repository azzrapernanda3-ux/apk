package id.sch.masalwashliyahstabat.exambrowser.prefs

import android.content.Context
import android.content.SharedPreferences
import androidx.core.content.edit
import id.sch.masalwashliyahstabat.exambrowser.BuildConfig

/**
 * Thin typed wrapper around SharedPreferences. We store only the small
 * subset of server config we need to bootstrap the WebView before the
 * next /config call returns.
 */
object Prefs {
    private const val FILE = "exam_browser_prefs"

    private const val KEY_STATUS           = "status"
    private const val KEY_CBT_URL          = "cbt_url"
    private const val KEY_WARNING_MSG      = "warning_message"
    private const val KEY_ALARM_ENABLED    = "alarm_enabled"
    private const val KEY_ALLOWED_DOMAINS  = "allowed_domains"
    private const val KEY_STUDENT_NAME     = "student_name"
    private const val KEY_STUDENT_ID       = "student_id"
    private const val KEY_API_BASE_URL     = "api_base_url"

    private lateinit var prefs: SharedPreferences

    fun init(ctx: Context) {
        prefs = ctx.applicationContext.getSharedPreferences(FILE, Context.MODE_PRIVATE)
    }

    // ---- server config snapshot ----
    var status: String
        get() = prefs.getString(KEY_STATUS, "nonaktif") ?: "nonaktif"
        set(v) = prefs.edit { putString(KEY_STATUS, v) }

    var cbtUrl: String
        get() = prefs.getString(KEY_CBT_URL, BuildConfig.DEFAULT_CBT_URL)
            ?: BuildConfig.DEFAULT_CBT_URL
        set(v) = prefs.edit { putString(KEY_CBT_URL, v) }

    var warningMessage: String
        get() = prefs.getString(
            KEY_WARNING_MSG,
            "Terdeteksi mencoba keluar dari Exam Browser."
        ) ?: "Terdeteksi mencoba keluar dari Exam Browser."
        set(v) = prefs.edit { putString(KEY_WARNING_MSG, v) }

    var alarmEnabled: Boolean
        get() = prefs.getBoolean(KEY_ALARM_ENABLED, true)
        set(v) = prefs.edit { putBoolean(KEY_ALARM_ENABLED, v) }

    var allowedDomains: List<String>
        get() = prefs.getString(KEY_ALLOWED_DOMAINS, "")
            ?.split('|')
            ?.filter { it.isNotBlank() }
            ?: listOf("cbt.masalwashliyahstabat.sch.id")
        set(v) = prefs.edit { putString(KEY_ALLOWED_DOMAINS, v.joinToString("|")) }

    var apiBaseUrl: String
        get() = prefs.getString(KEY_API_BASE_URL, BuildConfig.DEFAULT_API_BASE_URL)
            ?: BuildConfig.DEFAULT_API_BASE_URL
        set(v) = prefs.edit { putString(KEY_API_BASE_URL, v) }

    // ---- optional, supplied by the student via login form ----
    var studentName: String?
        get() = prefs.getString(KEY_STUDENT_NAME, null)
        set(v) = prefs.edit { putString(KEY_STUDENT_NAME, v) }

    var studentId: String?
        get() = prefs.getString(KEY_STUDENT_ID, null)
        set(v) = prefs.edit { putString(KEY_STUDENT_ID, v) }
}
