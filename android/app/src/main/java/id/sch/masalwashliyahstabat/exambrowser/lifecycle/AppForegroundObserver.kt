package id.sch.masalwashliyahstabat.exambrowser.lifecycle

import android.content.Context
import android.content.Intent
import android.util.Log
import androidx.lifecycle.DefaultLifecycleObserver
import androidx.lifecycle.LifecycleOwner
import id.sch.masalwashliyahstabat.exambrowser.alarm.AlarmManagerHelper
import id.sch.masalwashliyahstabat.exambrowser.log.ViolationLogger
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs
import id.sch.masalwashliyahstabat.exambrowser.ui.ViolationActivity

/**
 * Listens to ProcessLifecycleOwner — fires when the entire app goes to
 * background (Home, Recents, switch app) regardless of which Activity
 * was on top. We only react if Exam Lock is currently engaged.
 *
 * onStop fires after the user has actually navigated away, so we use it
 * as the "user moved away" signal and then escalate: alarm, full-screen
 * warning, server log.
 */
class AppForegroundObserver(
    private val appContext: Context,
) : DefaultLifecycleObserver {

    @Volatile var examLockEngaged: Boolean = false

    override fun onStop(owner: LifecycleOwner) {
        if (!examLockEngaged) return
        Log.w(TAG, "App went to background while exam lock engaged")

        if (Prefs.alarmEnabled) {
            AlarmManagerHelper.start(appContext)
        }

        ViolationLogger.log(
            appContext,
            type = "pindah_aplikasi",
            detail = "App lifecycle entered onStop while exam lock engaged"
        )

        // Bring a full-screen warning back to the foreground.
        val i = Intent(appContext, ViolationActivity::class.java).apply {
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP)
            putExtra(ViolationActivity.EXTRA_REASON, "pindah_aplikasi")
        }
        appContext.startActivity(i)
    }

    override fun onStart(owner: LifecycleOwner) {
        // App returned to foreground — alarm stops only after PIN, so do
        // nothing here. The alarm is silenced by AlarmManagerHelper.stop()
        // when a valid PIN is entered or exam lock is disengaged.
    }

    companion object {
        private const val TAG = "AppForegroundObserver"
    }
}
