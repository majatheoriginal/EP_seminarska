import java.net.URI

plugins {
    alias(libs.plugins.android.application)
}

val shopApiUrl = providers.gradleProperty("shopApiUrl")
    .getOrElse("https://localhost:8443/api/index.php")
val shopApiUri = URI(shopApiUrl)
require(shopApiUri.scheme == "https" && shopApiUri.host != null &&
    shopApiUri.userInfo == null && shopApiUri.query == null && shopApiUri.fragment == null) {
    "shopApiUrl mora biti poln naslov HTTPS brez prijavnih podatkov, poizvedbe ali fragmenta."
}

android {
    buildFeatures {
        buildConfig = true
    }
    namespace = "com.example.epprojektstrgovina"
    compileSdk {
        version = release(37)
    }

    defaultConfig {
        applicationId = "com.example.epprojektstrgovina"
        minSdk = 24
        targetSdk = 37
        versionCode = 1
        versionName = "1.0"
        buildConfigField("String", "SHOP_API_URL", "\"${shopApiUri.toASCIIString()}\"")

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
    }

    buildTypes {
        release {
            optimization {
                enable = true
                packageScope = setOf("androidx.**", "kotlin.**", "kotlinx.**")
            }
        }
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }
}

dependencies {
    implementation(libs.androidx.activity.ktx)
    implementation(libs.androidx.appcompat)
    implementation(libs.androidx.constraintlayout)
    implementation(libs.androidx.core.ktx)
    implementation(libs.material)
    testImplementation(libs.junit)
    androidTestImplementation(libs.androidx.espresso.core)
    androidTestImplementation(libs.androidx.junit)
}