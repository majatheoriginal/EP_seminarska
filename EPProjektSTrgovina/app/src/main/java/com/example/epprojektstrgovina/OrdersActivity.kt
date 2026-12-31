package com.example.epprojektstrgovina

import android.content.Intent
import android.os.Bundle
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.ListView
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.isVisible
import androidx.lifecycle.lifecycleScope
import java.io.IOException
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.launch
import org.json.JSONException

class OrdersActivity : AppCompatActivity() {
    private val prices = ArticlePrice()
    private lateinit var list: ListView
    private lateinit var title: TextView
    private lateinit var total: TextView
    private lateinit var progress: ProgressBar
    private lateinit var message: TextView
    private lateinit var retry: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContentView(R.layout.activity_orders)
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.orders_root)) { view, insets ->
            val bars = insets.getInsets(
                WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.displayCutout()
            )
            view.setPadding(bars.left, bars.top, bars.right, bars.bottom)
            insets
        }
        findViewById<Button>(R.id.orders_back).setOnClickListener { finish() }
        list = findViewById(R.id.orders_list)
        title = findViewById(R.id.orders_title)
        total = findViewById(R.id.orders_total)
        progress = findViewById(R.id.orders_progress)
        message = findViewById(R.id.orders_message)
        retry = findViewById(R.id.orders_retry)
        val id = intent.getStringExtra(ORDER_ID)
        if (id != null) title.text = getString(R.string.orders_number, id)
        retry.setOnClickListener { load(id) }
        load(id)
    }

    override fun onRestart() {
        super.onRestart()
        if (CustomerApi.customerName == null) finish()
    }

    private fun load(id: String?) {
        retry.isVisible = false
        message.isVisible = false
        list.isVisible = false
        total.isVisible = false
        progress.isVisible = true
        lifecycleScope.launch {
            try {
                if (id == null) showOrders(OrdersApi.load()) else showDetails(OrdersApi.loadDetails(id))
            } catch (error: OrdersApi.Error) {
                when (error.status) {
                    HttpsURLConnection.HTTP_UNAUTHORIZED -> {
                        Toast.makeText(this@OrdersActivity, R.string.profile_session_expired, Toast.LENGTH_LONG).show()
                        finish()
                    }
                    HttpsURLConnection.HTTP_NOT_FOUND -> showMessage(R.string.orders_unavailable)
                    else -> showMessage(R.string.orders_error, canRetry = true)
                }
            } catch (_: IOException) {
                showMessage(R.string.customer_network_error, canRetry = true)
            } catch (_: JSONException) {
                showMessage(R.string.orders_error, canRetry = true)
            } finally {
                progress.isVisible = false
            }
        }
    }

    private fun showOrders(orders: List<OrderSummary>) {
        if (orders.isEmpty()) {
            showMessage(R.string.orders_empty)
            return
        }
        showRows(orders.map(::formatOrder))
        list.setOnItemClickListener { _, _, position, _ ->
            startActivity(Intent(this, OrdersActivity::class.java).putExtra(ORDER_ID, orders[position].id))
        }
    }

    private fun showDetails(details: OrderDetails) {
        title.text = getString(R.string.orders_number, details.summary.id)
        showRows(details.items.map { item ->
            getString(R.string.cart_confirmation_line, item.name, prices.format(item.unitPrice),
                item.quantity, prices.format(item.subtotal))
        })
        total.text = getString(R.string.cart_total, prices.format(details.summary.totalInCents))
        total.isVisible = true
    }

    private fun formatOrder(order: OrderSummary): String {
        val status = when (order.status) {
            "neobdelano" -> getString(R.string.orders_pending)
            "potrjeno" -> getString(R.string.orders_confirmed)
            "preklicano" -> getString(R.string.orders_cancelled)
            "stornirano" -> getString(R.string.orders_reversed)
            else -> order.status
        }
        return getString(R.string.orders_row, order.id, order.orderedAt, status,
            prices.format(order.totalInCents))
    }

    private fun showRows(rows: List<String>) {
        list.adapter = ArrayAdapter(this, android.R.layout.simple_list_item_1, rows)
        list.isVisible = true
    }

    private fun showMessage(text: Int, canRetry: Boolean = false) {
        message.setText(text)
        message.isVisible = true
        retry.isVisible = canRetry
    }

    private companion object {
        const val ORDER_ID = "com.example.epprojektstrgovina.ORDER_ID"
    }
}
