package com.example.epprojektstrgovina

import java.math.BigDecimal
import java.text.NumberFormat
import java.util.Locale

internal class ArticlePrice {
    private val format = NumberFormat.getCurrencyInstance(Locale.forLanguageTag("sl-SI"))

    fun format(cents: Long): String = format.format(BigDecimal.valueOf(cents, 2))
}
