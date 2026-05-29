package id.sch.masalwashliyahstabat.exambrowser.api.model

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = true)
data class ConfigResponse(
    @Json(name = "ok")              val ok: Boolean = false,
    @Json(name = "status")          val status: String = "nonaktif",
    @Json(name = "cbt_url")         val cbtUrl: String = "",
    @Json(name = "warning_message") val warningMessage: String = "",
    @Json(name = "alarm_enabled")   val alarmEnabled: Boolean = true,
    @Json(name = "allowed_domains") val allowedDomains: List<String> = emptyList(),
    @Json(name = "error")           val error: String? = null,
    @Json(name = "message")         val message: String? = null,
)

@JsonClass(generateAdapter = true)
data class ValidatePinRequest(
    @Json(name = "pin")           val pin: String,
    @Json(name = "device_id")     val deviceId: String,
    @Json(name = "student_name")  val studentName: String? = null,
)

@JsonClass(generateAdapter = true)
data class LogViolationRequest(
    @Json(name = "occurred_at")    val occurredAt: String,
    @Json(name = "device_id")      val deviceId: String,
    @Json(name = "student_name")   val studentName: String?,
    @Json(name = "student_id")     val studentId: String?,
    @Json(name = "violation_type") val violationType: String,
    @Json(name = "detail")         val detail: String? = null,
    @Json(name = "app_version")    val appVersion: String? = null,
)

@JsonClass(generateAdapter = true)
data class OkResponse(
    @Json(name = "ok")      val ok: Boolean = false,
    @Json(name = "valid")   val valid: Boolean = false,
    @Json(name = "error")   val error: String? = null,
    @Json(name = "message") val message: String? = null,
    @Json(name = "id")      val id: Long? = null,
)
