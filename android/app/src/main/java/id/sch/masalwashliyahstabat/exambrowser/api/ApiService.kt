package id.sch.masalwashliyahstabat.exambrowser.api

import id.sch.masalwashliyahstabat.exambrowser.api.model.ConfigResponse
import id.sch.masalwashliyahstabat.exambrowser.api.model.LogViolationRequest
import id.sch.masalwashliyahstabat.exambrowser.api.model.OkResponse
import id.sch.masalwashliyahstabat.exambrowser.api.model.ValidatePinRequest
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST

/**
 * Retrofit interface mirroring the PHP endpoints under
 * /api/exam-browser/. The base URL is configurable at runtime so the
 * app can be repointed without rebuilding (see Prefs.apiBaseUrl).
 */
interface ApiService {

    @GET("config")
    suspend fun getConfig(): ConfigResponse

    @POST("validate-pin")
    suspend fun validatePin(@Body body: ValidatePinRequest): OkResponse

    @POST("log-violation")
    suspend fun logViolation(@Body body: LogViolationRequest): OkResponse
}
