package id.sch.masalwashliyahstabat.exambrowser.ui

import android.os.Build
import android.os.Bundle
import android.view.View
import android.widget.TextView
import androidx.activity.OnBackPressedCallback
import androidx.appcompat.app.AppCompatActivity
import id.sch.masalwashliyahstabat.exambrowser.ExamBrowserApp
import id.sch.masalwashliyahstabat.exambrowser.R
import id.sch.masalwashliyahstabat.exambrowser.alarm.AlarmManagerHelper
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs

/**
 * Full-screen "Anda terdeteksi keluar" warning. Shown when the
 * AppForegroundObserver detects the app went to background while the
 * exam was active. The alarm keeps ringing; only the correct PIN
 * dismisses it AND ends the exam, otherwise tapping "Lanjutkan ujian"
 * stops the alarm and resumes the WebView.
 */
class ViolationActivity : AppCompatActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O_MR1) {
            setShowWhenLocked(true)
            setTurnScreenOn(true)
        }

        setContentView(R.layout.activity_violation)
        WindowFlags.applyFullscreen(this)

        val reason = intent.getStringExtra(EXTRA_REASON) ?: "pindah_aplikasi"
        findViewById<TextView>(R.id.violationMessage).text = Prefs.warningMessage
        findViewById<TextView>(R.id.violationReason).text = getString(
            R.string.violation_reason_fmt, reason
        )

        findViewById<View>(R.id.violationResume).setOnClickListener {
            AlarmManagerHelper.stop(this)
            finish()
        }
        findViewById<View>(R.id.violationExit).setOnClickListener {
            PinDialog.show(this, this) {
                AlarmManagerHelper.stop(this)
                (application as ExamBrowserApp).foregroundObserver.examLockEngaged = false
                finishAffinity()
            }
        }

        // Block hardware Back on this screen.
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() = Unit
        })
    }

    companion object {
        const val EXTRA_REASON = "reason"
    }
}
