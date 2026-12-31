package com.example.epprojektstrgovina

import com.example.epprojektstrgovina.StoreHttp.readBody
import com.example.epprojektstrgovina.StoreHttp.writeJson
import java.io.IOException
import java.net.HttpCookie
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONException
import org.json.JSONObject

internal object CustomerApi {
    private const val COOKIE_NAME = "EPAPISESSID"

    private class Session(val name: String, val cookie: HttpCookie)

    @Volatile
    private var session: Session? = null

    val customerName: String?
        get() = session?.name

    enum class Result {
        SUCCESS, INVALID_CREDENTIALS, NETWORK_ERROR, SERVER_ERROR
    }

    suspend fun login(email: String, password: String): Result = post("prijava") { connection ->
        connection.writeJson(JSONObject().put("eposta", email).put("geslo", password))

        when (connection.responseCode) {
            HttpsURLConnection.HTTP_UNAUTHORIZED -> Result.INVALID_CREDENTIALS
            HttpsURLConnection.HTTP_OK -> {
                val customer = JSONObject(connection.readBody()).getJSONObject("stranka")
                val cookie = readSessionCookie(connection) ?: return@post Result.SERVER_ERROR
                session = Session(customer.getString("ime"), cookie)
                Result.SUCCESS
            }
            else -> Result.SERVER_ERROR
        }
    }

    suspend fun logout(): Result = post("odjava") { connection ->
        if (!attachSession(connection)) return@post Result.SUCCESS

        val ended = when (connection.responseCode) {
            HttpsURLConnection.HTTP_UNAUTHORIZED -> true
            HttpsURLConnection.HTTP_OK -> JSONObject(connection.readBody()).opt("odjavljen") == true
            else -> false
        }
        if (!ended) return@post Result.SERVER_ERROR

        clearSession()
        Result.SUCCESS
    }

    fun attachSession(connection: HttpsURLConnection): Boolean {
        val activeSession = session ?: return false
        connection.setRequestProperty("Cookie", "$COOKIE_NAME=${activeSession.cookie.value}")
        return true
    }

    fun clearSession() {
        session = null
    }

    fun updateCustomerName(name: String) {
        val activeSession = session ?: return
        session = Session(name, activeSession.cookie)
    }

    private suspend fun post(
        resource: String,
        request: (HttpsURLConnection) -> Result
    ): Result = withContext(Dispatchers.IO) {
        try {
            val connection = StoreHttp.open(resource)
            try {
                connection.requestMethod = "POST"
                request(connection)
            } finally {
                connection.disconnect()
            }
        } catch (_: IOException) {
            Result.NETWORK_ERROR
        } catch (_: JSONException) {
            Result.SERVER_ERROR
        }
    }

    private fun readSessionCookie(connection: HttpsURLConnection): HttpCookie? {
        // PHP lahko najprej pošlje začetni ID seje in nato obnovljenega.
        // Indeksirane glave so v vrstnem redu odgovora, zato velja zadnji piškotek.
        return generateSequence(1) { it + 1 }
            .takeWhile { connection.getHeaderFieldKey(it) != null }
            .filter { connection.getHeaderFieldKey(it).equals("Set-Cookie", ignoreCase = true) }
            .mapNotNull { connection.getHeaderField(it) }
            .flatMap { header ->
                try {
                    HttpCookie.parse(header).asSequence()
                } catch (_: IllegalArgumentException) {
                    emptySequence()
                }
            }
            .lastOrNull {
                it.name == COOKIE_NAME && it.secure && it.value.isNotBlank() && !it.hasExpired()
            }
    }
}
