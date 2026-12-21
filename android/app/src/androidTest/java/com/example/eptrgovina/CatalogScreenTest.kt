package com.example.eptrgovina

import androidx.compose.ui.test.assertIsDisplayed
import androidx.compose.ui.test.isDisplayed
import androidx.compose.ui.test.junit4.createComposeRule
import androidx.compose.ui.test.onNodeWithText
import androidx.compose.ui.test.performClick
import androidx.test.ext.junit.runners.AndroidJUnit4
import androidx.test.platform.app.InstrumentationRegistry
import com.example.eptrgovina.catalog.CatalogDataSource
import com.example.eptrgovina.catalog.CatalogResult
import com.example.eptrgovina.catalog.CatalogScreen
import com.example.eptrgovina.catalog.ProductDetails
import com.example.eptrgovina.catalog.ProductSummary
import com.example.eptrgovina.catalog.SampleCatalogDataSource
import com.example.eptrgovina.ui.theme.EPTrgovinaTheme
import kotlinx.coroutines.CompletableDeferred
import org.junit.Rule
import org.junit.Test
import org.junit.runner.RunWith

@RunWith(AndroidJUnit4::class)
class CatalogScreenTest {
    @get:Rule
    val compose = createComposeRule()

    @Test
    fun sampleCatalogShowsOnlyActiveProductsAndOpensDetails() {
        showCatalog(SampleCatalogDataSource())

        compose.waitUntil(5_000) {
            compose.onNodeWithText("Keramična skodelica").isDisplayed()
        }
        compose.onNodeWithText("Platnena vrečka").assertIsDisplayed()
        compose.onNodeWithText("Zvezek A5").assertIsDisplayed()
        compose.onNodeWithText("Leseno ravnilo").assertDoesNotExist()
        compose.onNodeWithText("Keramična skodelica").performClick()
        compose.waitUntil(5_000) {
            compose.onNodeWithText("Keramična skodelica za čaj ali kavo. Prostornina 350 ml.")
                .isDisplayed()
        }
        compose.onNodeWithText(label(R.string.catalog_back)).performClick()
        compose.onNodeWithText("Platnena vrečka").assertIsDisplayed()
    }

    @Test
    fun loadingAndNetworkErrorCanRetryToEmptyCatalog() {
        val firstRequest = CompletableDeferred<CatalogResult<List<ProductSummary>>>()
        var requests = 0
        showCatalog(object : CatalogDataSource {
            override suspend fun listActiveProducts(): CatalogResult<List<ProductSummary>> {
                requests++
                return if (requests == 1) firstRequest.await() else CatalogResult.Success(emptyList())
            }

            override suspend fun getActiveProduct(id: String): CatalogResult<ProductDetails?> =
                error("The empty catalog should not request product details")
        })

        compose.onNodeWithText(label(R.string.catalog_loading)).assertIsDisplayed()
        firstRequest.complete(CatalogResult.NetworkError)
        compose.waitUntil(5_000) {
            compose.onNodeWithText(label(R.string.catalog_network_error)).isDisplayed()
        }
        compose.onNodeWithText(label(R.string.catalog_retry)).performClick()
        compose.onNodeWithText(label(R.string.catalog_empty)).assertIsDisplayed()
    }

    @Test
    fun detailServerErrorCanRetryToUnavailableProduct() {
        val product = ProductSummary(id = "test", name = "Testni artikel", priceInCents = 100)
        var requests = 0
        showCatalog(object : CatalogDataSource {
            override suspend fun listActiveProducts(): CatalogResult<List<ProductSummary>> =
                CatalogResult.Success(listOf(product))

            override suspend fun getActiveProduct(id: String): CatalogResult<ProductDetails?> {
                check(id == product.id)
                requests++
                return if (requests == 1) CatalogResult.ServerError else CatalogResult.Success(null)
            }
        })

        compose.onNodeWithText(product.name).performClick()
        compose.onNodeWithText(label(R.string.catalog_server_error)).assertIsDisplayed()
        compose.onNodeWithText(label(R.string.catalog_retry)).performClick()
        compose.onNodeWithText(label(R.string.catalog_product_unavailable)).assertIsDisplayed()
    }

    private fun showCatalog(dataSource: CatalogDataSource) {
        compose.setContent {
            EPTrgovinaTheme {
                CatalogScreen(dataSource)
            }
        }
    }

    private fun label(id: Int): String =
        InstrumentationRegistry.getInstrumentation().targetContext.getString(id)
}
