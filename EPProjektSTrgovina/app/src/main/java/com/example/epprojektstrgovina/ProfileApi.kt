package com.example.epprojektstrgovina

import com.example.epprojektstrgovina.StoreHttp.readBody
import com.example.epprojektstrgovina.StoreHttp.writeJson
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONException
import org.json.JSONObject

internal data class CustomerProfile(
    val name: String,
    val surname: String,
    val email: String,
    val street: String,
    val houseNumber: String,
    val town: String,
    val postalCode: String
)

internal object ProfileApi {
    class Error(val status: Int, val detail: String? = null) : Exception()

    suspend fun load(): CustomerProfile = request("profil").toProfile()

    suspend fun save(profile: CustomerProfile): CustomerProfile {
        val body = JSONObject()
            .put("ime", profile.name)
            .put("priimek", profile.surname)
            .put("eposta", profile.email)
            .put("ulica", profile.street)
            .put("hisna_stevilka", profile.houseNumber)
            .put("posta", profile.town)
            .put("postna_stevilka", profile.postalCode)
        return request("profil", body).toProfile().also { CustomerApi.updateCustomerName(it.name) }
    }

    suspend fun changePassword(current: String, new: String, confirmation: String) {
        val body = JSONObject()
            .put("staro_geslo", current)
            .put("novo_geslo", new)
            .put("novo_geslo2", confirmation)
        if (request("geslo", body).opt("spremenjeno") != true) {
            throw JSONException("Missing password change confirmation")
        }
    }

    private fun JSONObject.toProfile(): CustomerProfile {
        val profile = getJSONObject("profil")
        return CustomerProfile(
            name = profile.getString("ime"),
            surname = profile.getString("priimek"),
            email = profile.getString("eposta"),
            street = profile.getString("ulica"),
            houseNumber = profile.getString("hisna_stevilka"),
            town = profile.getString("posta"),
            postalCode = profile.getString("postna_stevilka")
        )
    }

    private suspend fun request(resource: String, body: JSONObject? = null): JSONObject =
        withContext(Dispatchers.IO) {
            val connection = StoreHttp.open(resource)
            try {
                if (!CustomerApi.attachSession(connection)) {
                    throw Error(HttpsURLConnection.HTTP_UNAUTHORIZED)
                }
                if (body != null) {
                    connection.requestMethod = "POST"
                    connection.writeJson(body)
                }
                val status = connection.responseCode
                when (status) {
                    HttpsURLConnection.HTTP_OK -> JSONObject(connection.readBody())
                    HttpsURLConnection.HTTP_UNAUTHORIZED -> {
                        CustomerApi.clearSession()
                        throw Error(status)
                    }
                    400, 409, 422 -> {
                        val response = connection.errorStream?.bufferedReader(Charsets.UTF_8)
                            ?.use { it.readText() }
                        val detail = response?.let { JSONObject(it).optString("error") }
                        throw Error(status, detail?.takeIf { it.isNotBlank() })
                    }
                    else -> throw Error(status)
                }
            } finally {
                connection.disconnect()
            }
        }
}
