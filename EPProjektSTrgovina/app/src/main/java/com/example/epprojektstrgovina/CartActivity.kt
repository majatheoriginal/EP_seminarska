package com.example.epprojektstrgovina

import android.content.Intent
import android.os.Bundle
import android.view.View
import android.view.ViewGroup
import android.widget.BaseAdapter
import android.widget.Button
import android.widget.ListView
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import androidx.activity.viewModels
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.isVisible
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import kotlinx.coroutines.launch

class CartActivity : AppCompatActivity() {
    private val model: CartViewModel by viewModels()
    private val prices = ArticlePrice()
    private var confirmation: AlertDialog? = null
    private val editAddress = registerForActivityResult(ActivityResultContracts.StartActivityForResult()) {
        model.prepareCheckout()
    }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContentView(R.layout.activity_cart)
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.cart_root)) { view, insets ->
            val bars = insets.getInsets(
                WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.displayCutout()
            )
            view.setPadding(bars.left, bars.top, bars.right, bars.bottom)
            insets
        }

        val back = findViewById<Button>(R.id.cart_back)
        val checkout = findViewById<Button>(R.id.cart_checkout)
        val refresh = findViewById<Button>(R.id.cart_refresh)
        val progress = findViewById<ProgressBar>(R.id.cart_progress)
        val message = findViewById<TextView>(R.id.cart_message)
        val order = findViewById<TextView>(R.id.cart_order)
        val total = findViewById<TextView>(R.id.cart_total)
        val list = findViewById<ListView>(R.id.cart_items)
        val adapter = ItemsAdapter()
        list.adapter = adapter

        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (!model.state.value.submittingOrder) finish()
            }
        })
        back.setOnClickListener { onBackPressedDispatcher.onBackPressed() }
        checkout.setOnClickListener { model.prepareCheckout() }
        refresh.setOnClickListener {
            if (model.state.value.retryInvoice) model.prepareCheckout() else model.load()
        }

        if (model.state.value == CartState()) model.load()
        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                model.state.collect { state ->
                    if (state.expired) {
                        Toast.makeText(this@CartActivity, R.string.profile_session_expired, Toast.LENGTH_LONG).show()
                        finish()
                        return@collect
                    }
                    val cart = state.cart
                    val items = cart?.items.orEmpty()
                    adapter.update(items, enabled = !state.busy && !state.confirming)
                    list.isVisible = items.isNotEmpty()
                    total.isVisible = cart != null
                    cart?.let { total.text = getString(R.string.cart_total, prices.format(it.totalInCents)) }
                    progress.isVisible = state.busy
                    val status = state.message ?: R.string.cart_empty.takeIf { cart != null && items.isEmpty() }
                    message.isVisible = status != null
                    status?.let { message.setText(it) }
                    order.isVisible = state.orderId != null
                    state.orderId?.let { order.text = getString(R.string.cart_order_placed, it) }

                    checkout.isVisible = items.isNotEmpty()
                    checkout.isEnabled = !state.busy && !state.confirming
                    refresh.isVisible = !state.busy && state.message != null
                    refresh.setText(if (state.retryInvoice) R.string.articles_retry else R.string.cart_refresh)
                    back.isEnabled = !state.submittingOrder
                    if (state.buyer != null && cart != null && confirmation == null) {
                        showConfirmation(cart, state.buyer)
                    }
                }
            }
        }
    }

    override fun onDestroy() {
        confirmation?.setOnDismissListener(null)
        confirmation?.dismiss()
        super.onDestroy()
    }

    private fun showConfirmation(cart: Cart, buyer: CustomerProfile) {
        val summary = buildString {
            appendLine(getString(R.string.cart_invoice_buyer))
            appendLine("${buyer.name} ${buyer.surname}")
            appendLine("${buyer.street} ${buyer.houseNumber}")
            appendLine("${buyer.postalCode} ${buyer.town}")
            appendLine()
            appendLine(getString(R.string.cart_invoice_items))
            appendLine(cart.items.joinToString("\n\n") { item ->
                getString(
                    R.string.cart_confirmation_line,
                    item.name,
                    prices.format(item.priceInCents),
                    item.quantity,
                    prices.format(item.lineTotalInCents)
                )
            })
            appendLine()
            append(getString(R.string.cart_invoice_total, prices.format(cart.totalInCents)))
        }
        confirmation = AlertDialog.Builder(this)
            .setTitle(R.string.cart_confirm_title)
            .setMessage(summary)
            .setNeutralButton(R.string.cart_invoice_edit_address) { _, _ ->
                model.cancelCheckout()
                editAddress.launch(Intent(this, ProfileActivity::class.java))
            }
            .setNegativeButton(R.string.cart_invoice_back, null)
            .setPositiveButton(R.string.cart_confirm) { _, _ -> model.confirmCheckout() }
            .create().also { dialog ->
                dialog.setOnDismissListener {
                    confirmation = null
                    model.cancelCheckout()
                }
                dialog.show()
            }
    }

    private inner class ItemsAdapter : BaseAdapter() {
        private var items: List<CartItem> = emptyList()
        private var enabled = true

        fun update(items: List<CartItem>, enabled: Boolean) {
            if (this.items == items && this.enabled == enabled) return
            this.items = items
            this.enabled = enabled
            notifyDataSetChanged()
        }

        override fun getCount() = items.size
        override fun getItem(position: Int) = items[position]
        override fun getItemId(position: Int) = position.toLong()

        override fun getView(position: Int, convertView: View?, parent: ViewGroup): View {
            val row = convertView ?: layoutInflater.inflate(R.layout.item_cart, parent, false)
            val item = getItem(position)
            row.findViewById<TextView>(R.id.cart_item_name).text = item.name
            row.findViewById<TextView>(R.id.cart_item_price).text =
                getString(R.string.cart_unit_price, prices.format(item.priceInCents))
            row.findViewById<TextView>(R.id.cart_item_quantity).text =
                getString(R.string.cart_quantity, item.quantity)
            row.findViewById<TextView>(R.id.cart_item_total).text =
                getString(R.string.cart_line_total, prices.format(item.lineTotalInCents))
            row.findViewById<Button>(R.id.cart_item_decrease).apply {
                contentDescription = getString(R.string.cart_decrease, item.name)
                isEnabled = enabled && item.quantity > 1
                setOnClickListener { model.changeQuantity(item.id, item.quantity - 1) }
            }
            row.findViewById<Button>(R.id.cart_item_increase).apply {
                contentDescription = getString(R.string.cart_increase, item.name)
                isEnabled = enabled && item.quantity < Int.MAX_VALUE
                setOnClickListener { model.changeQuantity(item.id, item.quantity + 1) }
            }
            row.findViewById<Button>(R.id.cart_item_remove).apply {
                contentDescription = getString(R.string.cart_remove_item, item.name)
                isEnabled = enabled
                setOnClickListener { model.remove(item.id) }
            }
            return row
        }
    }
}
