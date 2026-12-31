package com.example.epprojektstrgovina

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import java.io.IOException
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import org.json.JSONException

internal data class CartState(
    val cart: Cart? = null,
    val busy: Boolean = false,
    val submittingOrder: Boolean = false,
    val buyer: CustomerProfile? = null,
    val retryInvoice: Boolean = false,
    val expired: Boolean = false,
    val orderId: String? = null,
    val message: Int? = null
) {
    val confirming: Boolean get() = buyer != null
}

class CartViewModel : ViewModel() {
    private val current = MutableStateFlow(CartState())
    internal val state = current.asStateFlow()

    internal fun load() = request { it.copy(cart = CartApi.load()) }

    internal fun add(id: String) = request {
        it.copy(cart = CartApi.add(id), message = R.string.cart_added)
    }

    internal fun changeQuantity(id: String, quantity: Int) = request {
        it.copy(cart = CartApi.changeQuantity(id, quantity))
    }

    internal fun remove(id: String) = request {
        it.copy(cart = CartApi.remove(id))
    }

    internal fun prepareCheckout() = request(preparingInvoice = true) {
        val cart = CartApi.load()
        val updated = it.copy(cart = cart)
        current.value = updated
        if (cart.items.isEmpty()) updated else updated.copy(buyer = ProfileApi.load())
    }

    internal fun cancelCheckout() {
        current.value = current.value.copy(buyer = null)
    }

    internal fun confirmCheckout() {
        val state = current.value
        if (!state.confirming || state.busy) return
        current.value = state.copy(buyer = null, orderId = null)
        request(submittingOrder = true) { pending ->
            val orderId = try {
                CartApi.checkout()
            } catch (error: CartApi.Error) {
                if (error.status != HttpsURLConnection.HTTP_CONFLICT) throw error
                return@request pending.copy(cart = null, message = R.string.cart_checkout_empty)
            }

            val placed = pending.copy(orderId = orderId, cart = null)
            current.value = placed
            placed.copy(cart = CartApi.load())
        }
    }

    private fun request(
        submittingOrder: Boolean = false,
        preparingInvoice: Boolean = false,
        operation: suspend (CartState) -> CartState
    ) {
        val state = current.value
        if (state.busy || state.confirming || state.expired) return
        val pending = state.copy(busy = true, submittingOrder = submittingOrder, retryInvoice = false, message = null)
        current.value = pending

        viewModelScope.launch {
            val result = try {
                operation(pending)
            } catch (error: CartApi.Error) {
                when (error.status) {
                    HttpsURLConnection.HTTP_UNAUTHORIZED -> current.value.copy(expired = true)
                    HttpsURLConnection.HTTP_NOT_FOUND -> failed(R.string.cart_item_unavailable)
                    422 -> failed(R.string.cart_invalid_quantity)
                    else -> failed(R.string.customer_server_error, orderMayHaveBeenPlaced = true)
                }
            } catch (error: ProfileApi.Error) {
                if (error.status == HttpsURLConnection.HTTP_UNAUTHORIZED) {
                    current.value.copy(expired = true)
                } else {
                    failed(R.string.customer_server_error)
                }
            } catch (_: IOException) {
                failed(R.string.customer_network_error, orderMayHaveBeenPlaced = true)
            } catch (_: JSONException) {
                failed(R.string.customer_server_error, orderMayHaveBeenPlaced = true)
            }
            current.value = result.copy(
                busy = false,
                submittingOrder = false,
                retryInvoice = preparingInvoice && !result.expired && result.message != null
            )
        }
    }

    private fun failed(message: Int, orderMayHaveBeenPlaced: Boolean = false): CartState {
        val state = current.value
        val uncertain = state.submittingOrder && state.cart != null && orderMayHaveBeenPlaced
        return state.copy(
            cart = if (state.submittingOrder) null else state.cart,
            message = if (uncertain) R.string.cart_checkout_unknown else message
        )
    }
}
