package id.sch.masalwashliyahstabat.exambrowser.kiosk

import android.app.admin.DeviceAdminReceiver
import android.content.ComponentName
import android.content.Context

class ExamBrowserDeviceAdminReceiver : DeviceAdminReceiver() {
    companion object {
        fun componentName(ctx: Context): ComponentName =
            ComponentName(ctx.applicationContext, ExamBrowserDeviceAdminReceiver::class.java)
    }
}
