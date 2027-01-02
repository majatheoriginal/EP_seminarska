package com.example.epprojektstrgovina

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

internal data class CustomerSessionState(
    val customerName: String? = CustomerApi.customerName,
    val busy: Boolean = false,
    val loginVisible: Boolean = false,
    @param:StringRes val error: Int? = null
)

class CustomerSessionViewModel : ViewModel() {
    private val currentState = MutableStateFlow(CustomerSessionState())
    internal val state = currentState.asStateFlow()

    fun login(email: String, password: String) {
        if (currentState.value.busy || currentState.value.customerName != null) return
        if (email.isBlank() || password.isEmpty()) {
            currentState.value = currentState.value.copy(error = R.string.customer_missing_fields)
            return
        }
        submit { CustomerApi.login(email.trim(), password) }
    }

    fun logout() {
        if (currentState.value.busy || currentState.value.customerName == null) return
        submit { CustomerApi.logout() }
    }

    fun refreshSession() {
        val state = currentState.value
        val customerName = CustomerApi.customerName
        if (!state.busy && state.customerName != customerName) {
            currentState.value = CustomerSessionState(customerName = customerName)
        }
    }

    fun setLoginVisible(visible: Boolean) {
        if (currentState.value.busy || currentState.value.customerName != null) return
        currentState.value = currentState.value.copy(loginVisible = visible, error = null)
    }

    private fun submit(request: suspend () -> CustomerApi.Result) {
        currentState.value = currentState.value.copy(busy = true, error = null)
        viewModelScope.launch {
            val error = when (request()) {
                CustomerApi.Result.SUCCESS -> null
                CustomerApi.Result.INVALID_CREDENTIALS -> R.string.customer_bad_credentials
                CustomerApi.Result.NETWORK_ERROR -> R.string.customer_network_error
                CustomerApi.Result.SERVER_ERROR -> R.string.customer_server_error
            }
            currentState.value = CustomerSessionState(
                loginVisible = error != null && currentState.value.loginVisible,
                error = error
            )
        }
    }
}
