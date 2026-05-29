package id.sch.masalwashliyahstabat.exambrowser

import android.app.Application
import androidx.lifecycle.ProcessLifecycleOwner
import id.sch.masalwashliyahstabat.exambrowser.lifecycle.AppForegroundObserver
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs

class ExamBrowserApp : Application() {

    val foregroundObserver: AppForegroundObserver by lazy {
        AppForegroundObserver(this)
    }

    override fun onCreate() {
        super.onCreate()
        instance = this
        Prefs.init(this)
        ProcessLifecycleOwner.get().lifecycle.addObserver(foregroundObserver)
    }

    companion object {
        @Volatile lateinit var instance: ExamBrowserApp
            private set
    }
}
