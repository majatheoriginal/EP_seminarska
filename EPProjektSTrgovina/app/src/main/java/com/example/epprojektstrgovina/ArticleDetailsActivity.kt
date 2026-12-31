package com.example.epprojektstrgovina

import android.content.Context
import android.content.Intent
import android.os.Bundle
import android.util.Log
import android.view.View
import android.widget.Button
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.activity.viewModels
import androidx.annotation.StringRes
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.isVisible
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import java.io.IOException
import kotlinx.coroutines.launch
import org.json.JSONException

class ArticleDetailsActivity : AppCompatActivity() {
    private val cart: CartViewModel by viewModels()
    private lateinit var details: View
    private lateinit var status: View
    private lateinit var progress: ProgressBar
    private lateinit var message: TextView
    private lateinit var retry: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContentView(R.layout.activity_article_details)
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.article_details_root)) { view, insets ->
            val systemBars = insets.getInsets(
                WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.displayCutout()
            )
            view.setPadding(systemBars.left, systemBars.top, systemBars.right, systemBars.bottom)
            insets
        }

        findViewById<Button>(R.id.article_details_back).setOnClickListener { finish() }
        details = findViewById(R.id.article_details_content)
        status = findViewById(R.id.article_details_status)
        progress = findViewById(R.id.article_details_progress)
        message = findViewById(R.id.article_details_message)
        retry = findViewById(R.id.article_details_retry)

        val id = intent.getStringExtra(EXTRA_ARTICLE_ID)
        if (id.isNullOrBlank()) {
            showStatus(R.string.article_details_unavailable)
            return
        }

        retry.setOnClickListener { loadArticle(id) }
        bindCartAction(id)
        loadArticle(id)
    }

    private fun bindCartAction(id: String) {
        val add = findViewById<Button>(R.id.article_details_add_to_cart)
        val sending = findViewById<ProgressBar>(R.id.article_details_cart_progress)
        val feedback = findViewById<TextView>(R.id.article_details_cart_message)
        val prices = ArticlePrice()
        add.setOnClickListener { cart.add(id) }

        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                cart.state.collect { state ->
                    if (state.expired) {
                        Toast.makeText(this@ArticleDetailsActivity, R.string.profile_session_expired, Toast.LENGTH_LONG).show()
                        finish()
                        return@collect
                    }
                    add.isVisible = CustomerApi.customerName != null
                    add.isEnabled = !state.busy
                    sending.isVisible = state.busy
                    val updated = state.cart
                    feedback.text = when {
                        state.message == R.string.cart_added && updated != null -> getString(
                            R.string.cart_added_summary,
                            updated.items.sumOf { it.quantity.toLong() },
                            prices.format(updated.totalInCents)
                        )
                        else -> state.message?.let { getString(it) }
                    }
                    feedback.isVisible = !feedback.text.isNullOrEmpty()
                }
            }
        }
    }

    private fun loadArticle(id: String) {
        showStatus(R.string.article_details_loading, loading = true)
        lifecycleScope.launch {
            val result = try {
                ArticlesApi.fetchArticle(id)
            } catch (error: IOException) {
                showLoadError(error)
                return@launch
            } catch (error: JSONException) {
                showLoadError(error)
                return@launch
            }

            if (result == null) {
                showStatus(R.string.article_details_unavailable)
                return@launch
            }

            findViewById<TextView>(R.id.article_details_name).text = result.article.name
            findViewById<TextView>(R.id.article_details_description).text = result.description
            findViewById<TextView>(R.id.article_details_price).text =
                ArticlePrice().format(result.article.priceInCents)
            status.isVisible = false
            details.isVisible = true
        }
    }

    private fun showLoadError(error: Exception) {
        Log.w("ArticleDetails", "Could not load article", error)
        showStatus(R.string.article_details_error, canRetry = true)
    }

    private fun showStatus(
        @StringRes text: Int,
        loading: Boolean = false,
        canRetry: Boolean = false
    ) {
        details.isVisible = false
        status.isVisible = true
        progress.isVisible = loading
        message.setText(text)
        retry.isVisible = canRetry
    }

    companion object {
        private const val EXTRA_ARTICLE_ID = "com.example.epprojektstrgovina.ARTICLE_ID"

        internal fun createIntent(context: Context, id: String) =
            Intent(context, ArticleDetailsActivity::class.java).putExtra(EXTRA_ARTICLE_ID, id)
    }
}
