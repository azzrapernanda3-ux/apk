# Device Owner / Kiosk Mode

A normal Android app cannot prevent the user from pressing Home, opening
notifications, or switching apps. The only way to fully lock the device
is to provision the Exam Browser as **Device Owner**, which has to be
done on a **factory-reset device, before any other account is added**.

The repo's `KioskManager` already calls `startLockTask()` when the app
is Device Owner, so all you need to do is the provisioning step.

## Option A — ADB provisioning (simplest)

1. Factory reset the tablet. Skip Google account / Wi-Fi during setup
   wizard (or finish the wizard then remove every account from
   Settings → Accounts).
2. Enable Developer Options → USB debugging.
3. Install the APK:
   ```
   adb install android/app/build/outputs/apk/release/app-release.apk
   ```
4. Set Device Owner:
   ```
   adb shell dpm set-device-owner \
       id.sch.masalwashliyahstabat.exambrowser/.kiosk.ExamBrowserDeviceAdminReceiver
   ```
   You should see `Success: Device owner set to package ...`.
5. Launch the app. The kiosk banner in `MainActivity` should now
   disappear, and `startLockTask()` will run when the exam begins —
   the status bar will be hidden and Home/Recents will be blocked.

If `set-device-owner` fails with "Not allowed to set the device owner
because there are already several users on the device", finish removing
all accounts (Settings → Accounts, and Settings → Users) and try again.

## Option B — QR-code provisioning (for fleets)

For multiple tablets, use Android Enterprise QR provisioning. You
need an EMM, or you can build a quick provisioning QR with the
`android.app.extra.PROVISIONING_DEVICE_ADMIN_COMPONENT_NAME` payload —
see Google's
[Set up a fully managed device](https://developers.google.com/android/work/play/emm-api/full-managed-device)
docs. Out of scope for this repo, but the receiver in
`ExamBrowserDeviceAdminReceiver` is already wired for it.

## Releasing Device Owner

If the school ever wants the tablet back as a regular device:

```
adb shell dpm remove-active-admin \
    id.sch.masalwashliyahstabat.exambrowser/.kiosk.ExamBrowserDeviceAdminReceiver
```

(or factory reset).

## Why not "use accessibility services to block Home"?

That trick used to work on older Android versions and is what most
"exam locker" apps on Play Store still ship. It is fragile, gets
flagged by Play Protect, and breaks every few releases. Device Owner
is the supported API and is what this project uses.
