package com.example.eptrgovina.catalog

import kotlinx.coroutines.delay

class SampleCatalogDataSource : CatalogDataSource {
    override suspend fun listActiveProducts(): CatalogResult<List<ProductSummary>> {
        delay(350)
        val products = entries.filter { it.active }.map { it.details.product }
        return CatalogResult.Success(products)
    }

    override suspend fun getActiveProduct(id: String): CatalogResult<ProductDetails?> {
        delay(350)
        val entry = entries.firstOrNull { it.active && it.details.product.id == id }
        return CatalogResult.Success(entry?.details)
    }

    private data class Entry(val details: ProductDetails, val active: Boolean)

    private val entries = listOf(
        Entry(
            ProductDetails(
                ProductSummary(id = "1", name = "Keramična skodelica", priceInCents = 890),
                description = "Keramična skodelica za čaj ali kavo. Prostornina 350 ml.",
            ),
            active = true,
        ),
        Entry(
            ProductDetails(
                ProductSummary(id = "2", name = "Platnena vrečka", priceInCents = 650),
                description = "Bombažna vrečka z dolgima ročajema za vsakodnevne nakupe.",
            ),
            active = true,
        ),
        Entry(
            ProductDetails(
                ProductSummary(id = "3", name = "Zvezek A5", priceInCents = 490),
                description = "Zvezek z 80 črtastimi listi in kartonskimi platnicami.",
            ),
            active = true,
        ),
        Entry(
            ProductDetails(
                ProductSummary(id = "4", name = "Leseno ravnilo", priceInCents = 290),
                description = "Leseno ravnilo dolžine 20 cm.",
            ),
            active = false,
        ),
    )
}
