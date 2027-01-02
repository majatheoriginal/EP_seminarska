package com.example.epprojektstrgovina

import com.example.epprojektstrgovina.StoreHttp.readBody
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject

internal data class OrderSummary(
    val id: String,
    val orderedAt: String,
    val status: String,
    val totalInCents: Long
)

internal data class OrderLine(val name: String, val quantity: Int, val unitPrice: Long, val subtotal: Long)
internal data class OrderDetails(val summary: OrderSummary, val items: List<OrderLine>)

internal object OrdersApi {
    class Error(val status: Int) : Exception()

    suspend fun load(): List<OrderSummary> = withContext(Dispatchers.IO) {
        val orders = JSONArray(get())
        List(orders.length()) { orders.getJSONObject(it).toSummary() }
    }

    suspend fun loadDetails(id: String): OrderDetails = withContext(Dispatchers.IO) {
        val order = JSONObject(get(id))
        val items = order.getJSONArray("items")
        OrderDetails(order.toSummary(), List(items.length()) { index ->
            val item = items.getJSONObject(index)
            OrderLine(item.getString("name"), item.getInt("quantity"),
                item.getLong("priceInCents"), item.getLong("lineTotalInCents"))
        })
    }

    private fun JSONObject.toSummary() = OrderSummary(
        getString("id"), getString("orderedAt"), getString("status"), getLong("totalInCents")
    )

    private fun get(id: String? = null): String {
        val connection = StoreHttp.open("narocila", id)
        try {
            if (!CustomerApi.attachSession(connection)) {
                throw Error(HttpsURLConnection.HTTP_UNAUTHORIZED)
            }
            val status = connection.responseCode
            if (status == HttpsURLConnection.HTTP_UNAUTHORIZED) CustomerApi.clearSession()
            if (status != HttpsURLConnection.HTTP_OK) throw Error(status)
            return connection.readBody()
        } finally {
            connection.disconnect()
        }
    }
}
