package id.sch.masalwashliyahstabat.exambrowser.ui

import android.annotation.SuppressLint
import android.app.DownloadManager
import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Bundle
import android.os.Environment
import android.view.View
import android.webkit.CookieManager
import android.webkit.DownloadListener
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import com.google.android.material.floatingactionbutton.FloatingActionButton
import id.sch.masalwashliyahstabat.exambrowser.ExamBrowserApp
import id.sch.masalwashliyahstabat.exambrowser.R
import id.sch.masalwashliyahstabat.exambrowser.alarm.AlarmManagerHelper
import id.sch.masalwashliyahstabat.exambrowser.kiosk.KioskManager
import id.sch.masalwashliyahstabat.exambrowser.log.ViolationLogger
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs

/**
 * The actual exam screen:
 *  - Hardened WebView (JS, DOM storage, file upload, downloads)
 *  - Host whitelist
 *  - Floating "Keluar" button that prompts PIN
 *  - Back button is swallowed (with warning)
 *  - Engages Lock Task if Device Owner
 *  - Marks the foreground observer so leaving the app fires the alarm
 */
class WebViewActivity : AppCompatActivity() {

    private lateinit var webView: WebView
    private var pendingFileChooser: ValueCallback<Array<Uri>>? = null

    private val fileChooserLauncher = registerForActivityResult(
        ActivityResultContracts.StartActivityForResult()
    ) { result ->
        val uris: Array<Uri>? = WebChromeClient.FileChooserParams.parseResult(
            result.resultCode, result.data
        )
        pendingFileChooser?.onReceiveValue(uris)
        pendingFileChooser = null
    }

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_webview)
        WindowFlags.applyFullscreen(this)

        // Engage exam lock at the lifecycle level so background-detection
        // observer can react.
        (application as ExamBrowserApp).foregroundObserver.examLockEngaged = true

        // Try to enter Lock Task if Device Owner.
        KioskManager.engage(this)

        webView = findViewById(R.id.webView)
        configureWebView()

        findViewById<FloatingActionButton>(R.id.exitFab).setOnClickListener {
            promptExit()
        }

        // Swallow hardware Back.
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                ViolationLogger.log(
                    this@WebViewActivity,
                    type = "tombol_back",
                    detail = "back swallowed"
                )
                if (webView.canGoBack()) {
                    webView.goBack()
                } else {
                    Toast.makeText(
                        this@WebViewActivity,
                        R.string.toast_back_blocked,
                        Toast.LENGTH_SHORT
                    ).show()
                }
            }
        })

        webView.loadUrl(Prefs.cbtUrl)
    }

    @SuppressLint("SetJavaScriptEnabled")
    private fun configureWebView() {
        val s: WebSettings = webView.settings
        s.javaScriptEnabled = true
        s.domStorageEnabled = true
        s.databaseEnabled = true
        s.javaScriptCanOpenWindowsAutomatically = true
        s.setSupportMultipleWindows(false)
        s.allowFileAccess = false
        s.allowContentAccess = true
        s.mediaPlaybackRequiresUserGesture = false
        s.mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
        s.cacheMode = WebSettings.LOAD_DEFAULT
        s.userAgentString = s.userAgentString + " ExamBrowser/${packageManager
            .getPackageInfo(packageName, 0).versionName}"

        CookieManager.getInstance().setAcceptCookie(true)
        CookieManager.getInstance().setAcceptThirdPartyCookies(webView, false)

        webView.webViewClient = ExamWebViewClient()
        webView.webChromeClient = ExamChromeClient()

        webView.setDownloadListener(DownloadListener { url, _, contentDisposition, mimeType, _ ->
            handleDownload(url, contentDisposition, mimeType)
        })
    }

    private fun handleDownload(url: String, contentDisposition: String?, mimeType: String?) {
        if (!isHostAllowed(Uri.parse(url).host)) {
            ViolationLogger.log(this, "domain_diblokir", "download blocked: $url")
            toast(R.string.toast_blocked_domain)
            return
        }
        try {
            val req = DownloadManager.Request(Uri.parse(url)).apply {
                setMimeType(mimeType)
                addRequestHeader("User-Agent", webView.settings.userAgentString)
                setNotificationVisibility(
                    DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED
                )
                setDestinationInExternalPublicDir(
                    Environment.DIRECTORY_DOWNLOADS,
                    URLUtil.guessFileName(url, contentDisposition, mimeType)
                )
            }
            (getSystemService(Context.DOWNLOAD_SERVICE) as DownloadManager).enqueue(req)
            toast(R.string.toast_download_started)
        } catch (t: Throwable) {
            toast(R.string.toast_download_failed)
        }
    }

    private fun isHostAllowed(host: String?): Boolean {
        if (host.isNullOrBlank()) return false
        val allow = Prefs.allowedDomains
        val h = host.lowercase()
        return allow.any { d ->
            val dl = d.lowercase()
            h == dl || h.endsWith(".$dl")
        }
    }

    private fun promptExit() {
        PinDialog.show(this, this) {
            AlarmManagerHelper.stop(this)
            (application as ExamBrowserApp).foregroundObserver.examLockEngaged = false
            KioskManager.disengage(this)
            ViolationLogger.log(this, "keluar_aplikasi", "exit via PIN")
            finishAndRemoveTask()
        }
    }

    override fun onPause() {
        super.onPause()
        // ProcessLifecycleOwner observer (AppForegroundObserver) handles
        // the cheating detection at process scope. Nothing to do here.
    }

    override fun onDestroy() {
        // If we exit cleanly via PinDialog we already disengaged; this is
        // the belt-and-braces path.
        (application as ExamBrowserApp).foregroundObserver.examLockEngaged = false
        AlarmManagerHelper.stop(this)
        webView.destroy()
        super.onDestroy()
    }

    private fun toast(@androidx.annotation.StringRes res: Int) {
        Toast.makeText(this, res, Toast.LENGTH_SHORT).show()
    }

    // --- WebViewClient -------------------------------------------------
    private inner class ExamWebViewClient : WebViewClient() {

        override fun shouldOverrideUrlLoading(
            view: WebView, request: WebResourceRequest
        ): Boolean {
            val url = request.url
            val host = url.host
            return if (isHostAllowed(host)) {
                false // let WebView load
            } else {
                ViolationLogger.log(
                    this@WebViewActivity,
                    "domain_diblokir",
                    "blocked: $url"
                )
                AlertDialog.Builder(this@WebViewActivity)
                    .setTitle(R.string.blocked_title)
                    .setMessage(getString(R.string.blocked_message_fmt, host ?: "?"))
                    .setPositiveButton(R.string.action_ok, null)
                    .show()
                true
            }
        }
    }

    // --- ChromeClient (file upload, JS dialogs, fullscreen) ------------
    private inner class ExamChromeClient : WebChromeClient() {

        override fun onShowFileChooser(
            webView: WebView,
            filePathCallback: ValueCallback<Array<Uri>>,
            fileChooserParams: FileChooserParams
        ): Boolean {
            pendingFileChooser?.onReceiveValue(null)
            pendingFileChooser = filePathCallback
            val intent = fileChooserParams.createIntent()
            return try {
                fileChooserLauncher.launch(intent)
                true
            } catch (_: Throwable) {
                pendingFileChooser = null
                false
            }
        }
    }
}
