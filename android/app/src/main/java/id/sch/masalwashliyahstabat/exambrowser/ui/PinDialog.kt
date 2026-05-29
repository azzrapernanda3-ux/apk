package id.sch.masalwashliyahstabat.exambrowser.ui

import android.content.Context
import android.text.InputType
import android.view.LayoutInflater
import android.view.View
import android.widget.EditText
import androidx.appcompat.app.AlertDialog
import androidx.lifecycle.LifecycleOwner
import androidx.lifecycle.lifecycleScope
import id.sch.masalwashliyahstabat.exambrowser.R
import id.sch.masalwashliyahstabat.exambrowser.api.RetrofitClient
import id.sch.masalwashliyahstabat.exambrowser.api.model.ValidatePinRequest
import id.sch.masalwashliyahstabat.exambrowser.log.ViolationLogger
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

/**
 * "Keluar" PIN dialog. The user types a numeric PIN; we validate it
 * against the server. On success the [onSuccess] callback fires
 * (typically: stop alarm, leave lock task, finishAffinity).
 */
object PinDialog {

    fun show(
        context: Context,
        owner: LifecycleOwner,
        onSuccess: () -> Unit,
    ) {
        val view = LayoutInflater.from(context)
            .inflate(R.layout.dialog_pin, null, false)
        val input = view.findViewById<EditText>(R.id.pinInput)
        val errorView = view.findViewById<View>(R.id.pinError)

        input.inputType = InputType.TYPE_CLASS_NUMBER or InputType.TYPE_NUMBER_VARIATION_PASSWORD

        val dialog = AlertDialog.Builder(context)
            .setTitle(R.string.pin_dialog_title)
            .setView(view)
            .setPositiveButton(R.string.action_validate, null) // override below
            .setNegativeButton(R.string.action_cancel) { d, _ -> d.dismiss() }
            .setCancelable(false)
            .create()

        dialog.setOnShowListener {
            dialog.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener {
                val pin = input.text.toString().trim()
                if (pin.length < 4) {
                    errorView.visibility = View.VISIBLE
                    return@setOnClickListener
                }
                owner.lifecycleScope.launch {
                    val ok = validate(context, pin)
                    if (ok) {
                        dialog.dismiss()
                        onSuccess()
                    } else {
                        errorView.visibility = View.VISIBLE
                        input.text?.clear()
                    }
                }
            }
        }
        dialog.show()
    }

    private suspend fun validate(ctx: Context, pin: String): Boolean = withContext(Dispatchers.IO) {
        try {
            val resp = RetrofitClient.api.validatePin(
                ValidatePinRequest(
                    pin = pin,
                    deviceId = ViolationLogger.deviceId(ctx),
                    studentName = Prefs.studentName,
                )
            )
            resp.ok && resp.valid
        } catch (t: Throwable) {
            // Log so the manager can see suspicious offline attempts.
            ViolationLogger.log(
                ctx, type = "pin_gagal",
                detail = "Validation network error: ${t.message}"
            )
            false
        }
    }
}
