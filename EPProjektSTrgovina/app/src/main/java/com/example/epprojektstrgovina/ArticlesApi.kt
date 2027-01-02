package com.example.epprojektstrgovina

import com.example.epprojektstrgovina.StoreHttp.readBody
import java.io.IOException
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.withContext
import org.json.JSONArray
import org.json.JSONObject

internal data class Article(val id: String, val name: String, val priceInCents: Long)

internal data class ArticleDetails(val article: Article, val description: String)

internal object ArticlesApi {
    suspend fun fetchArticles(): List<Article> = withContext(Dispatchers.IO) {
        val articles = JSONArray(get())
        List(articles.length()) { index ->
            articles.getJSONObject(index).toArticle()
        }
    }

    suspend fun fetchArticle(id: String): ArticleDetails? = withContext(Dispatchers.IO) {
        val body = try {
            get(id)
        } catch (error: HttpError) {
            if (error.status == HttpsURLConnection.HTTP_NOT_FOUND) return@withContext null
            throw error
        }
        val item = JSONObject(body)
        ArticleDetails(item.toArticle(), item.getString("description"))
    }

    private fun JSONObject.toArticle() = Article(
        id = getString("id"),
        name = getString("name"),
        priceInCents = getLong("priceInCents")
    )

    private fun get(id: String? = null): String {
        val connection = StoreHttp.open("artikli", id)
        try {
            connection.requestMethod = "GET"

            val status = connection.responseCode
            if (status !in 200..299) throw HttpError(status)

            return connection.readBody()
        } finally {
            connection.disconnect()
        }
    }

    private class HttpError(val status: Int) : IOException("HTTP $status")
}
