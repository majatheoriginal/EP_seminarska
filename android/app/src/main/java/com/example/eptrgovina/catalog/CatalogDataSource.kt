package com.example.eptrgovina.catalog

data class ProductSummary(
    val id: String,
    val name: String,
    val priceInCents: Long,
)

data class ProductDetails(
    val product: ProductSummary,
    val description: String,
)

sealed interface CatalogResult<out T> {
    data class Success<T>(val value: T) : CatalogResult<T>
    data object NetworkError : CatalogResult<Nothing>
    data object ServerError : CatalogResult<Nothing>
}

interface CatalogDataSource {
    suspend fun listActiveProducts(): CatalogResult<List<ProductSummary>>

    // A successful lookup returns null when the product does not exist or is inactive.
    suspend fun getActiveProduct(id: String): CatalogResult<ProductDetails?>
}
