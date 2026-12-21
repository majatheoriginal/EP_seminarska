package com.example.eptrgovina.catalog

import androidx.activity.compose.BackHandler
import androidx.annotation.StringRes
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.lazy.rememberLazyListState
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedCard
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.getValue
import androidx.compose.runtime.key
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.saveable.rememberSaveable
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import com.example.eptrgovina.R
import java.math.BigDecimal
import java.text.NumberFormat
import java.util.Locale

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CatalogScreen(dataSource: CatalogDataSource, dataLabel: String? = null) {
    var selectedId by rememberSaveable { mutableStateOf<String?>(null) }
    val productId = selectedId
    BackHandler(enabled = productId != null) { selectedId = null }

    val listState = rememberLazyListState()
    var listResult by remember(dataSource) {
        mutableStateOf<CatalogResult<List<ProductSummary>>?>(null)
    }
    var listAttempt by remember(dataSource) { mutableIntStateOf(0) }
    LaunchedEffect(dataSource, listAttempt) {
        listResult = dataSource.listActiveProducts()
    }

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        stringResource(
                            if (productId == null) R.string.catalog_title
                            else R.string.catalog_details_title
                        )
                    )
                },
                navigationIcon = {
                    if (productId != null) {
                        TextButton(onClick = { selectedId = null }) {
                            Text(stringResource(R.string.catalog_back))
                        }
                    }
                },
            )
        },
    ) { innerPadding ->
        Column(Modifier.fillMaxSize().padding(innerPadding)) {
            if (dataLabel != null) {
                Text(
                    text = dataLabel,
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 4.dp),
                    style = MaterialTheme.typography.labelLarge,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                )
            }

            if (productId == null) {
                CatalogLoadContent(
                    result = listResult,
                    onRetry = {
                        listResult = null
                        listAttempt++
                    },
                ) { products ->
                    if (products.isEmpty()) {
                        CatalogMessage(R.string.catalog_empty)
                    } else {
                        LazyColumn(
                            state = listState,
                            modifier = Modifier.fillMaxSize(),
                            contentPadding = PaddingValues(16.dp),
                            verticalArrangement = Arrangement.spacedBy(12.dp),
                        ) {
                            items(products, key = { it.id }) { product ->
                                OutlinedCard(
                                    onClick = { selectedId = product.id },
                                    modifier = Modifier.fillMaxWidth(),
                                ) {
                                    Column(Modifier.padding(16.dp)) {
                                        Text(product.name, style = MaterialTheme.typography.titleMedium)
                                        Text(formatPrice(product.priceInCents))
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                key(productId) {
                    ProductDetailsScreen(dataSource = dataSource, productId = productId)
                }
            }
        }
    }
}

@Composable
private fun ProductDetailsScreen(dataSource: CatalogDataSource, productId: String) {
    var result by remember(dataSource) { mutableStateOf<CatalogResult<ProductDetails?>?>(null) }
    var attempt by remember(dataSource) { mutableIntStateOf(0) }
    LaunchedEffect(dataSource, productId, attempt) {
        result = dataSource.getActiveProduct(productId)
    }

    CatalogLoadContent(
        result = result,
        onRetry = {
            result = null
            attempt++
        },
    ) { details ->
        if (details == null) {
            CatalogMessage(R.string.catalog_product_unavailable)
        } else {
            Column(
                modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                Text(details.product.name, style = MaterialTheme.typography.headlineSmall)
                Text(
                    text = formatPrice(details.product.priceInCents),
                    style = MaterialTheme.typography.titleLarge,
                )
                Text(details.description, style = MaterialTheme.typography.bodyLarge)
            }
        }
    }
}

@Composable
private fun <T> CatalogLoadContent(
    result: CatalogResult<T>?,
    onRetry: () -> Unit,
    content: @Composable (T) -> Unit,
) {
    when (result) {
        null -> Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
            Column(
                horizontalAlignment = Alignment.CenterHorizontally,
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                CircularProgressIndicator()
                Text(stringResource(R.string.catalog_loading))
            }
        }

        CatalogResult.NetworkError -> CatalogMessage(R.string.catalog_network_error, onRetry)
        CatalogResult.ServerError -> CatalogMessage(R.string.catalog_server_error, onRetry)
        is CatalogResult.Success -> content(result.value)
    }
}

@Composable
private fun CatalogMessage(@StringRes message: Int, onRetry: (() -> Unit)? = null) {
    Box(Modifier.fillMaxSize().padding(24.dp), contentAlignment = Alignment.Center) {
        Column(
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.spacedBy(12.dp),
        ) {
            Text(stringResource(message), textAlign = TextAlign.Center)
            if (onRetry != null) {
                Button(onClick = onRetry) {
                    Text(stringResource(R.string.catalog_retry))
                }
            }
        }
    }
}

private fun formatPrice(priceInCents: Long): String =
    NumberFormat.getCurrencyInstance(Locale.forLanguageTag("sl-SI"))
        .format(BigDecimal.valueOf(priceInCents, 2))
