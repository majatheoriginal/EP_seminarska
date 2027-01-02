package com.example.epprojektstrgovina

import androidx.core.net.toUri
import java.net.URL
import javax.net.ssl.HttpsURLConnection
import org.json.JSONObject

internal object StoreHttp {
    private const val API_URL = BuildConfig.SHOP_API_URL

    fun open(resource: String, id: String? = null): HttpsURLConnection {
        val url = API_URL.toUri().buildUpon().appendQueryParameter("vir", resource)
        if (id != null) url.appendQueryParameter("id", id)

        return (URL(url.build().toString()).openConnection() as HttpsURLConnection).apply {
            connectTimeout = 10_000
            readTimeout = 10_000
            instanceFollowRedirects = false
            useCaches = false
            setRequestProperty("Accept", "application/json")
        }
    }

    fun HttpsURLConnection.writeJson(json: JSONObject) {
        val body = json.toString().toByteArray(Charsets.UTF_8)
        doOutput = true
        setRequestProperty("Content-Type", "application/json")
        setFixedLengthStreamingMode(body.size)
        outputStream.use { it.write(body) }
    }

    fun HttpsURLConnection.readBody(): String =
        inputStream.bufferedReader(Charsets.UTF_8).use { it.readText() }
}
