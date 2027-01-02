package com.example.epprojektstrgovina

import com.example.epprojektstrgovina.StoreHttp.readBody
import com.example.epprojektstrgovina.StoreHttp.writeJson
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONException
import org.json.JSONObject

internal data class CartItem(
    val id: String,
    val name: String,
    val priceInCents: Long,
    val quantity: Int,
    val lineTotalInCents: Long
)

internal data class Cart(val items: List<CartItem>, val totalInCents: Long)

internal object CartApi {
    class Error(val status: Int) : Exception()

    suspend fun load(): Cart = request("kosarica").toCart()

    suspend fun add(id: String): Cart = update("dodaj", id, 1)

    suspend fun changeQuantity(id: String, quantity: Int): Cart = update("kolicina", id, quantity)

    suspend fun remove(id: String): Cart = update("odstrani", id)

    suspend fun checkout(): String =
        request("nakup", JSONObject(), HttpsURLConnection.HTTP_CREATED)
            .getString("orderId").also {
                if (it.isBlank() || it == "null") throw JSONException("Missing order ID")
            }

    private suspend fun update(action: String, id: String, quantity: Int? = null): Cart {
        val body = JSONObject().put("akcija", action).put("artikel_id", id)
        if (quantity != null) body.put("kolicina", quantity)
        return request("kosarica", body).toCart()
    }

    private fun JSONObject.toCart(): Cart {
        val items = getJSONArray("items")
        return Cart(
            items = List(items.length()) { index ->
                val item = items.getJSONObject(index)
                CartItem(
                    id = item.getString("id"),
                    name = item.getString("name"),
                    priceInCents = item.getLong("priceInCents"),
                    quantity = item.getInt("quantity"),
                    lineTotalInCents = item.getLong("lineTotalInCents")
                )
            },
            totalInCents = getLong("totalInCents")
        )
    }

    private suspend fun request(
        resource: String,
        body: JSONObject? = null,
        successStatus: Int = HttpsURLConnection.HTTP_OK
    ): JSONObject = withContext(Dispatchers.IO) {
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
            if (status == HttpsURLConnection.HTTP_UNAUTHORIZED) CustomerApi.clearSession()
            if (status != successStatus) throw Error(status)
            JSONObject(connection.readBody())
        } finally {
            connection.disconnect()
        }
    }
}
