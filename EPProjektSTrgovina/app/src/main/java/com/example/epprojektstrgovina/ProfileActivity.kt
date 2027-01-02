package com.example.epprojektstrgovina

import android.os.Bundle
import android.view.View
import android.widget.Button
import android.widget.EditText
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast
import androidx.activity.enableEdgeToEdge
import androidx.activity.viewModels
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.isVisible
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.repeatOnLifecycle
import kotlinx.coroutines.launch

class ProfileActivity : AppCompatActivity() {
    private val model: ProfileViewModel by viewModels()

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()
        setContentView(R.layout.activity_profile)
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.profile_root)) { view, insets ->
            val padding = insets.getInsets(
                WindowInsetsCompat.Type.systemBars() or WindowInsetsCompat.Type.displayCutout() or
                    WindowInsetsCompat.Type.ime()
            )
            view.setPadding(padding.left, padding.top, padding.right, padding.bottom)
            insets
        }
        findViewById<Button>(R.id.profile_back).setOnClickListener { finish() }

        val form = findViewById<View>(R.id.profile_form)
        val name = findViewById<EditText>(R.id.profile_name)
        val surname = findViewById<EditText>(R.id.profile_surname)
        val email = findViewById<EditText>(R.id.profile_email)
        val street = findViewById<EditText>(R.id.profile_street)
        val houseNumber = findViewById<EditText>(R.id.profile_house_number)
        val town = findViewById<EditText>(R.id.profile_town)
        val postalCode = findViewById<EditText>(R.id.profile_postal_code)
        val oldPassword = findViewById<EditText>(R.id.profile_old_password)
        val newPassword = findViewById<EditText>(R.id.profile_new_password)
        val confirmation = findViewById<EditText>(R.id.profile_password_confirmation)
        val save = findViewById<Button>(R.id.profile_save)
        val changePassword = findViewById<Button>(R.id.profile_change_password)
        val retry = findViewById<Button>(R.id.profile_retry)
        val progress = findViewById<ProgressBar>(R.id.profile_progress)
        val message = findViewById<TextView>(R.id.profile_message)
        val editable = listOf(name, surname, email, street, houseNumber, town, postalCode,
            oldPassword, newPassword, confirmation, save, changePassword)
        var shownProfile = if (savedInstanceState == null) null else model.state.value.profile

        save.setOnClickListener {
            model.save(CustomerProfile(
                name.text.toString(), surname.text.toString(), email.text.toString(),
                street.text.toString(), houseNumber.text.toString(), town.text.toString(),
                postalCode.text.toString()
            ))
        }
        retry.setOnClickListener { model.load() }
        changePassword.setOnClickListener {
            model.changePassword(oldPassword.text.toString(), newPassword.text.toString(),
                confirmation.text.toString())
        }

        lifecycleScope.launch {
            repeatOnLifecycle(Lifecycle.State.STARTED) {
                model.state.collect { state ->
                    if (state.expired) {
                        Toast.makeText(this@ProfileActivity, R.string.profile_session_expired, Toast.LENGTH_LONG).show()
                        finish()
                        return@collect
                    }
                    val profile = state.profile
                    if (profile != null && profile !== shownProfile) {
                        name.setText(profile.name)
                        surname.setText(profile.surname)
                        email.setText(profile.email)
                        street.setText(profile.street)
                        houseNumber.setText(profile.houseNumber)
                        town.setText(profile.town)
                        postalCode.setText(profile.postalCode)
                        shownProfile = profile
                    }
                    if (state.message == R.string.profile_password_changed) {
                        oldPassword.text.clear()
                        newPassword.text.clear()
                        confirmation.text.clear()
                    }
                    form.isVisible = profile != null
                    editable.forEach { it.isEnabled = !state.busy }
                    progress.isVisible = state.busy
                    retry.isVisible = !state.busy && profile == null
                    message.text = state.detail ?: state.message?.let { getString(it) }
                    message.isVisible = !message.text.isNullOrEmpty()
                }
            }
        }
    }
}
