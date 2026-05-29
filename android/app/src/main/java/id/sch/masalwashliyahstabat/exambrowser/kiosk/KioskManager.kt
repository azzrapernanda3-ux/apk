package id.sch.masalwashliyahstabat.exambrowser.kiosk

import android.app.Activity
import android.app.admin.DevicePolicyManager
import android.content.Context
import android.os.Build
import android.util.Log
import id.sch.masalwashliyahstabat.exambrowser.log.ViolationLogger

/**
 * Two modes:
 *  - **Standard**: just dim the system bars and swallow Back. Works on
 *    any phone, but the student can still pull down notifications and
 *    Recents.
 *  - **Full kiosk (Lock Task)**: the app is provisioned as Device Owner
 *    and uses startLockTask() to hide everything. Requires ADB
 *    provisioning on a factory-reset device — see docs/DEVICE_OWNER.md.
 *
 * This class never promises "we're fully locked" when the app isn't
 * actually Device Owner; callers can check [canFullLockdown] and warn
 * the user.
 */
object KioskManager {

    private const val TAG = "KioskManager"

    fun canFullLockdown(ctx: Context): Boolean {
        val dpm = ctx.getSystemService(Context.DEVICE_POLICY_SERVICE)
            as DevicePolicyManager
        return dpm.isDeviceOwnerApp(ctx.packageName)
    }

    /**
     * Try to enter Lock Task / full kiosk. Safe to call even if we're
     * not Device Owner — falls back to standard mode and logs a
     * 'kiosk_tidak_aktif' violation so the manager knows this device is
     * not in full lockdown.
     */
    fun engage(activity: Activity) {
        val dpm = activity.getSystemService(Context.DEVICE_POLICY_SERVICE)
            as DevicePolicyManager

        if (dpm.isDeviceOwnerApp(activity.packageName)) {
            try {
                val admin = ExamBrowserDeviceAdminReceiver.componentName(activity)
                // Allow only our own package in lock task.
                dpm.setLockTaskPackages(admin, arrayOf(activity.packageName))
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.P) {
                    // Block status bar, notifications, keyguard, recents.
                    dpm.setLockTaskFeatures(
                        admin,
                        DevicePolicyManager.LOCK_TASK_FEATURE_NONE
                    )
                }
                activity.startLockTask()
                Log.i(TAG, "Lock task started (full kiosk)")
                return
            } catch (t: Throwable) {
                Log.w(TAG, "startLockTask failed", t)
            }
        } else {
            Log.w(TAG, "Not device owner — running in standard protection mode")
            ViolationLogger.log(
                activity,
                type = "kiosk_tidak_aktif",
                detail = "Device owner is not set; running standard mode"
            )
        }
    }

    fun disengage(activity: Activity) {
        try {
            activity.stopLockTask()
        } catch (t: Throwable) {
            // stopLockTask throws if we're not actually in lock task,
            // which is fine; just log it.
            Log.d(TAG, "stopLockTask: ${t.message}")
        }
    }
}
