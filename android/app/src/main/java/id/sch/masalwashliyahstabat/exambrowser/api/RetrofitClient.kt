package id.sch.masalwashliyahstabat.exambrowser.api

import com.squareup.moshi.Moshi
import com.squareup.moshi.kotlin.reflect.KotlinJsonAdapterFactory
import id.sch.masalwashliyahstabat.exambrowser.BuildConfig
import id.sch.masalwashliyahstabat.exambrowser.prefs.Prefs
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.moshi.MoshiConverterFactory
import java.util.concurrent.TimeUnit

object RetrofitClient {

    @Volatile private var cachedBaseUrl: String? = null
    @Volatile private var cachedApi: ApiService? = null

    val api: ApiService
        get() {
            val base = Prefs.apiBaseUrl.ensureTrailingSlash()
            val cur = cachedApi
            if (cur != null && cachedBaseUrl == base) return cur
            synchronized(this) {
                val recheck = cachedApi
                if (recheck != null && cachedBaseUrl == base) return recheck
                val built = build(base)
                cachedApi = built
                cachedBaseUrl = base
                return built
            }
        }

    private fun build(baseUrl: String): ApiService {
        val logging = HttpLoggingInterceptor().apply {
            level = if (BuildConfig.DEBUG)
                HttpLoggingInterceptor.Level.BODY
            else
                HttpLoggingInterceptor.Level.NONE
        }

        val client = OkHttpClient.Builder()
            .addInterceptor { chain ->
                val req = chain.request().newBuilder()
                    .addHeader("X-Api-Key", BuildConfig.API_KEY)
                    .addHeader("Accept", "application/json")
                    .build()
                chain.proceed(req)
            }
            .addInterceptor(logging)
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(20, TimeUnit.SECONDS)
            .writeTimeout(20, TimeUnit.SECONDS)
            .build()

        val moshi = Moshi.Builder()
            .add(KotlinJsonAdapterFactory())
            .build()

        return Retrofit.Builder()
            .baseUrl(baseUrl)
            .client(client)
            .addConverterFactory(MoshiConverterFactory.create(moshi))
            .build()
            .create(ApiService::class.java)
    }

    private fun String.ensureTrailingSlash(): String =
        if (endsWith('/')) this else "$this/"
}
