package com.learnvow.gateway.service

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import androidx.core.content.ContextCompat
import com.learnvow.gateway.data.GatewayPrefs

class BootCompletedReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        val action = intent.action ?: return
        if (action != Intent.ACTION_BOOT_COMPLETED && action != Intent.ACTION_MY_PACKAGE_REPLACED) {
            return
        }

        val prefs = GatewayPrefs(context)
        if (!prefs.setupCompleted || prefs.gatewaySecret.isBlank()) return

        prefs.appendLog(
            category = "SYSTEM",
            title = "Device booted — auto-starting Gateway",
            detail = "Will run 2-hour bKash/Nagad inbox catch-up scan & resume OTP polling."
        )

        val svc = Intent(context, GatewayForegroundService::class.java).apply {
            this.action = GatewayForegroundService.ACTION_START
        }
        try {
            ContextCompat.startForegroundService(context, svc)
        } catch (e: Throwable) {
            prefs.appendLog("SYSTEM", "Boot auto-start blocked by OS", e.message ?: "Open app once", isError = true)
        }
    }
}
