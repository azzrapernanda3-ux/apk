package id.sch.masalwashliyahstabat.exambrowser.ui

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.widget.TextView
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import id.sch.masalwashliyahstabat.exambrowser.R
import id.sch.masalwashliyahstabat.exambrowser.api.RetrofitClient
import id.sch.masalwashliyahstabat.exambrowser.kiosk.KioskManager
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

/**
 * Splash: fetches /config, persists the relevant bits to Prefs and
 * either:
 *   - status == "aktif"   -> opens WebViewActivity
 *   - status == "nonaktif" -> shows the "belum diaktifkan" screen
 *
 * Also displays a banner if Device Owner mode is unavailable.
 */
class MainActivity : AppCompatActivity() {

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)
        WindowFlags.applyFullscreen(this)

        findViewById<View>(R.id.retryButton).setOnClickListener { loadConfig() }

        if (!KioskManager.canFullLockdown(this)) {
            findViewById<View>(R.id.kioskBanner).visibility = View.VISIBLE
        }

        loadConfig()
    }

    private fun loadConfig() {
        setState(R.id.stateLoading)
        lifecycleScope.launch {
            val result = runCatching {
                withContext(Dispatchers.IO) { RetrofitClient.api.getConfig() }
            }
            result.onSuccess { cfg ->
                if (!cfg.ok) {
                    showError(cfg.message ?: "Server menolak permintaan konfigurasi.")
                    return@onSuccess
                }
                Prefs.status         = cfg.status
                Prefs.cbtUrl         = cfg.cbtUrl
                Prefs.warningMessage = cfg.warningMessage
                Prefs.alarmEnabled   = cfg.alarmEnabled
                if (cfg.allowedDomains.isNotEmpty()) {
                    Prefs.allowedDomains = cfg.allowedDomains
                }

                if (cfg.status == "aktif") {
                    startActivity(Intent(this@MainActivity, WebViewActivity::class.java))
                    finish()
                } else {
                    showDisabled()
                }
            }
            result.onFailure { t ->
                showError("Tidak bisa menghubungi server: ${t.message}")
            }
        }
    }

    private fun showDisabled() {
        setState(R.id.stateDisabled)
    }

    private fun showError(msg: String) {
        setState(R.id.stateError)
        findViewById<TextView>(R.id.errorMessage).text = msg
    }

    private fun setState(visibleId: Int) {
        intArrayOf(R.id.stateLoading, R.id.stateDisabled, R.id.stateError).forEach {
            findViewById<View>(it).visibility =
                if (it == visibleId) View.VISIBLE else View.GONE
        }
    }
}
