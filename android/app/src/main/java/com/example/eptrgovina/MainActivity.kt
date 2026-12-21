package com.example.eptrgovina

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.ui.res.stringResource
import com.example.eptrgovina.catalog.CatalogScreen
import com.example.eptrgovina.catalog.SampleCatalogDataSource
import com.example.eptrgovina.ui.theme.EPTrgovinaTheme

class MainActivity : ComponentActivity() {
    private val catalogDataSource = SampleCatalogDataSource()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContent {
            EPTrgovinaTheme {
                CatalogScreen(
                    dataSource = catalogDataSource,
                    dataLabel = stringResource(R.string.catalog_sample_data),
                )
            }
        }
    }
}
