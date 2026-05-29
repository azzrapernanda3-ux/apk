package id.sch.masalwashliyahstabat.exambrowser.alarm

import android.content.Context
import android.media.AudioAttributes
import android.media.AudioManager
import android.media.MediaPlayer
import android.media.RingtoneManager
import android.os.Build
import android.os.VibrationEffect
import android.os.Vibrator
import android.os.VibratorManager
import android.util.Log

/**
 * Loud anti-cheat alarm using MediaPlayer (default alarm ringtone) plus
 * the device vibrator. Volume is forced to alarm-max for the duration.
 * Stops only when stop() is called (after correct PIN or after exam
 * lock is released).
 */
object AlarmManagerHelper {

    private const val TAG = "AlarmManagerHelper"

    @Volatile private var player: MediaPlayer? = null
    @Volatile private var previousAlarmVolume: Int = -1

    @Synchronized
    fun start(ctx: Context) {
        if (player != null) return
        Log.w(TAG, "ALARM START")

        forceMaxAlarmVolume(ctx)

        try {
            val uri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_ALARM)
                ?: RingtoneManager.getDefaultUri(RingtoneManager.TYPE_RINGTONE)

            player = MediaPlayer().apply {
                setAudioAttributes(
                    AudioAttributes.Builder()
                        .setUsage(AudioAttributes.USAGE_ALARM)
                        .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                        .build()
                )
                setDataSource(ctx, uri)
                isLooping = true
                setVolume(1f, 1f)
                prepare()
                start()
            }
        } catch (t: Throwable) {
            Log.e(TAG, "MediaPlayer failed", t)
            player = null
        }

        vibrate(ctx)
    }

    @Synchronized
    fun stop(ctx: Context) {
        player?.let {
            try { if (it.isPlaying) it.stop() } catch (_: Throwable) {}
            try { it.release() } catch (_: Throwable) {}
        }
        player = null
        restoreAlarmVolume(ctx)
        Log.w(TAG, "ALARM STOP")
    }

    val isRinging: Boolean
        get() = player != null

    private fun forceMaxAlarmVolume(ctx: Context) {
        try {
            val am = ctx.getSystemService(Context.AUDIO_SERVICE) as AudioManager
            previousAlarmVolume = am.getStreamVolume(AudioManager.STREAM_ALARM)
            val max = am.getStreamMaxVolume(AudioManager.STREAM_ALARM)
            am.setStreamVolume(AudioManager.STREAM_ALARM, max, 0)
        } catch (t: Throwable) {
            Log.w(TAG, "could not raise alarm volume", t)
        }
    }

    private fun restoreAlarmVolume(ctx: Context) {
        if (previousAlarmVolume < 0) return
        try {
            val am = ctx.getSystemService(Context.AUDIO_SERVICE) as AudioManager
            am.setStreamVolume(AudioManager.STREAM_ALARM, previousAlarmVolume, 0)
        } catch (_: Throwable) {}
        previousAlarmVolume = -1
    }

    @Suppress("DEPRECATION")
    private fun vibrate(ctx: Context) {
        try {
            val vibrator: Vibrator? = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                val vm = ctx.getSystemService(Context.VIBRATOR_MANAGER_SERVICE)
                    as VibratorManager
                vm.defaultVibrator
            } else {
                ctx.getSystemService(Context.VIBRATOR_SERVICE) as? Vibrator
            }
            val pattern = longArrayOf(0, 800, 200, 800, 200)
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                vibrator?.vibrate(VibrationEffect.createWaveform(pattern, 0))
            } else {
                vibrator?.vibrate(pattern, 0)
            }
        } catch (_: Throwable) {}
    }
}
