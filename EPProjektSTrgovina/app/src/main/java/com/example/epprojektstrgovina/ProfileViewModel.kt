package com.example.epprojektstrgovina

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import java.io.IOException
import javax.net.ssl.HttpsURLConnection
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import org.json.JSONException

internal data class ProfileState(
    val profile: CustomerProfile? = null,
    val busy: Boolean = false,
    val expired: Boolean = false,
    @param:StringRes val message: Int? = null,
    val detail: String? = null
)

class ProfileViewModel : ViewModel() {
    private val current = MutableStateFlow(ProfileState())
    internal val state = current.asStateFlow()

    init {
        load()
    }

    internal fun load() = submit { copy(profile = ProfileApi.load()) }

    internal fun save(profile: CustomerProfile) = submit {
        copy(profile = ProfileApi.save(profile), message = R.string.profile_saved)
    }

    internal fun changePassword(old: String, new: String, confirmation: String) {
        if (current.value.busy) return
        val error = when {
            old.isEmpty() || new.isEmpty() || confirmation.isEmpty() -> R.string.customer_missing_fields
            new != confirmation -> R.string.profile_password_mismatch
            else -> null
        }
        if (error != null) {
            current.value = current.value.copy(message = error, detail = null)
            return
        }
        submit {
            ProfileApi.changePassword(old, new, confirmation)
            copy(message = R.string.profile_password_changed)
        }
    }

    private fun submit(operation: suspend ProfileState.() -> ProfileState) {
        if (current.value.busy) return
        val pending = current.value.copy(busy = true, message = null, detail = null)
        current.value = pending
        viewModelScope.launch {
            val result = try {
                pending.operation()
            } catch (error: ProfileApi.Error) {
                pending.copy(
                    expired = error.status == HttpsURLConnection.HTTP_UNAUTHORIZED,
                    message = R.string.customer_server_error,
                    detail = error.detail
                )
            } catch (_: IOException) {
                pending.copy(message = R.string.customer_network_error)
            } catch (_: JSONException) {
                pending.copy(message = R.string.customer_server_error)
            }
            current.value = result.copy(busy = false)
        }
    }
}
