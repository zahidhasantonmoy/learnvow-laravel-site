package com.learnvow.gateway

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import com.learnvow.gateway.data.GatewayPrefs
import com.learnvow.gateway.service.GatewayForegroundService
import com.learnvow.gateway.ui.MainScreen
import com.learnvow.gateway.ui.SetupWizardScreen
import com.learnvow.gateway.ui.theme.LearnVowGatewayTheme

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        GatewayForegroundService.ensureNotificationChannels(this)
        val prefs = GatewayPrefs(this)

        setContent {
            LearnVowGatewayTheme {
                var showWizard by remember { mutableStateOf(!prefs.setupCompleted) }
                if (showWizard) {
                    SetupWizardScreen(
                        prefs = prefs,
                        onCompleted = { showWizard = false }
                    )
                } else {
                    MainScreen(
                        prefs = prefs,
                        onReopenWizard = { showWizard = true }
                    )
                }
            }
        }
    }
}
