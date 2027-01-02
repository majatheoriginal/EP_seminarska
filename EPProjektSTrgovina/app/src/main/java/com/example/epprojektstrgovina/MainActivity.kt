package com.example.epprojektstrgovina

import android.content.Intent
import android.os.Bundle
import android.util.Log
import android.view.View
import android.view.ViewGroup
import android.widget.ArrayAdapter
import android.widget.Button
import android.widget.EditText
import android.widget.ListView
import android.widget.ProgressBar
import android.widget.TextView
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

class MainActivity : AppCompatActivity() {
    private val customerSession: CustomerSessionViewModel by viewModels()
    private lateinit var articlesList: ListView
    private lateinit var status: View
    private lateinit var progress: ProgressBar
    private lateinit var message: TextView
    private lateinit var retry: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContentView(R.layout.activity_main)
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.main)) { v, insets ->
            val systemBars = insets.getInsets(
                WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.displayCutout()
            )
            v.setPadding(systemBars.left, systemBars.top, systemBars.right, systemBars.bottom)
            insets
        }

        articlesList = findViewById(R.id.articles_list)
        articlesList.setOnItemClickListener { parent, _, position, _ ->
            val article = parent.getItemAtPosition(position) as Article
            startActivity(ArticleDetailsActivity.createIntent(this, article.id))
        }
        status = findViewById(R.id.articles_status)
        progress = findViewById(R.id.articles_progress)
        message = findViewById(R.id.articles_message)
        retry = findViewById(R.id.articles_retry)
        retry.setOnClickListener { loadArticles() }
        bindCustomerSession()
        loadArticles()
    }

    override fun onResume() {
        super.onResume()
        customerSession.refreshSession()
    }

    private fun bindCustomerSession() {
        val name = findViewById<TextView>(R.id.customer_name)
        val action = findViewById<Button>(R.id.customer_action)
        val profile = findViewById<Button>(R.id.customer_profile)
        profile.setOnClickListener {
            if (CustomerApi.customerName != null && !customerSession.state.value.busy) {
                startActivity(Intent(this, ProfileActivity::class.java))
            }
        }
        val cart = findViewById<Button>(R.id.customer_cart)
        cart.setOnClickListener {
            if (CustomerApi.customerName != null && !customerSession.state.value.busy) {
                startActivity(Intent(this, CartActivity::class.java))
            }
        }
        val orders = findViewById<Button>(R.id.customer_orders)
        orders.setOnClickListener {
            if (CustomerApi.customerName != null && !customerSession.state.value.busy) {
                startActivity(Intent(this, OrdersActivity::class.java))
            }
        }
        val form = findViewById<View>(R.id.customer_login_form)
        val email = findViewById<EditText>(R.id.customer_email)
        val password = findViewById<EditText>(R.id.customer_password)
        val submit = findViewById<Button>(R.id.customer_submit)
        val sending = findViewById<ProgressBar>(R.id.customer_progress)
        val error = findViewById<TextView>(R.id.customer_error)

        action.setOnClickListener {
            val state = customerSession.state.value
            if (state.customerName != null) {
                customerSession.logout()
            } else {
                customerSession.setLoginVisible(!state.loginVisible)
            }
        }
        submit.setOnClickListener {
            customerSession.login(email.text.toString(), password.text.toString())
        }

        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                customerSession.state.collect { state ->
                    val signedIn = state.customerName != null
                    name.isVisible = signedIn
                    profile.isVisible = signedIn
                    profile.isEnabled = !state.busy
                    cart.isVisible = signedIn
                    cart.isEnabled = !state.busy
                    orders.isVisible = signedIn
                    orders.isEnabled = !state.busy
                    name.text = state.customerName?.let { getString(R.string.customer_signed_in, it) }
                    form.isVisible = state.loginVisible
                    action.setText(
                        when {
                            signedIn && state.error != null -> R.string.articles_retry
                            signedIn -> R.string.customer_logout
                            state.loginVisible -> R.string.customer_cancel
                            else -> R.string.customer_login
                        }
                    )
                    action.isEnabled = !state.busy
                    submit.isEnabled = !state.busy
                    email.isEnabled = !state.busy
                    password.isEnabled = !state.busy
                    sending.isVisible = state.busy
                    error.isVisible = state.error != null
                    error.text = state.error?.let { getString(it) }
                    if (!state.loginVisible) password.text.clear()
                }
            }
        }
    }

    private fun loadArticles() {
        showStatus(R.string.articles_loading, loading = true)
        lifecycleScope.launch {
            val articles = try {
                ArticlesApi.fetchArticles()
            } catch (error: IOException) {
                showLoadError(error)
                return@launch
            } catch (error: JSONException) {
                showLoadError(error)
                return@launch
            }

            if (articles.isEmpty()) {
                showStatus(R.string.articles_empty)
            } else {
                articlesList.adapter = ArticleAdapter(articles)
                articlesList.isVisible = true
                status.isVisible = false
            }
        }
    }

    private fun showLoadError(error: Exception) {
        Log.w("Articles", "Could not load articles", error)
        showStatus(R.string.articles_error, canRetry = true)
    }

    private fun showStatus(
        @StringRes text: Int,
        loading: Boolean = false,
        canRetry: Boolean = false
    ) {
        articlesList.isVisible = false
        status.isVisible = true
        progress.isVisible = loading
        message.setText(text)
        retry.isVisible = canRetry
    }

    private inner class ArticleAdapter(articles: List<Article>) :
        ArrayAdapter<Article>(this@MainActivity, R.layout.item_article, articles) {
        private val priceFormat = ArticlePrice()

        override fun getView(position: Int, convertView: View?, parent: ViewGroup): View {
            val row = convertView ?: layoutInflater.inflate(R.layout.item_article, parent, false)
            val article = requireNotNull(getItem(position))
            row.findViewById<TextView>(R.id.article_name).text = article.name
            row.findViewById<TextView>(R.id.article_price).text =
                priceFormat.format(article.priceInCents)
            return row
        }
    }
}
