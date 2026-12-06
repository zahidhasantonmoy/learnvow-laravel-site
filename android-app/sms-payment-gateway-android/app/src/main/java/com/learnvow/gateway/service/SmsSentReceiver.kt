package com.learnvow.gateway.service

import android.app.Activity
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.telephony.SmsManager
import com.learnvow.gateway.data.GatewayApiClient
import com.learnvow.gateway.data.GatewayPrefs
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch

class SmsSentReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != ACTION_SMS_SENT) return

        val smsId = intent.getLongExtra("sms_id", -1L)
        val simSlot = intent.getIntExtra("sim_slot", 1)
        val segments = intent.getIntExtra("segments", 1)
        val phone = intent.getStringExtra("phone").orEmpty()
        val isBroadcast = intent.getBooleanExtra("is_broadcast", false)
        if (smsId <= 0L) return

        // IMPORTANT: Read resultCode BEFORE calling goAsync(), because goAsync() detaches mPendingResult
        // from the receiver and makes this.resultCode always return 0!
        val resultCode = this.resultCode
        val pendingResult = goAsync()
        val prefs = GatewayPrefs(context)
        val api = GatewayApiClient(prefs)

        CoroutineScope(Dispatchers.IO).launch {
            try {
                if (resultCode == Activity.RESULT_OK) {
                    val remaining = prefs.deductSimBalance(simSlot, segments)
                    prefs.recordSimSuccess(simSlot, isBroadcast)
                    prefs.appendLog(
                        category = if (isBroadcast) "BROADCAST" else "OTP",
                        title = "${if (isBroadcast) "Broadcast" else "OTP"} Sent via SIM $simSlot ($segments seg)",
                        detail = "Job #$smsId -> $phone (SIM $simSlot bal: $remaining)",
                    )
                    api.reportSmsStatus(smsId, "sent", simSlot, null)

                    if (remaining <= prefs.lowBalanceThreshold) {
                        val title = if (remaining == 0) {
                            "SIM $simSlot SMS Balance Empty (0)"
                        } else {
                            "Low SMS Balance on SIM $simSlot ($remaining left)"
                        }
                        GatewayForegroundService.postAlert(
                            context,
                            notificationId = 2000 + simSlot,
                            title = title,
                            body = "Top up your SMS bundle and tap '+ Add SMS' in LearnVow Gateway."
                        )
                    }
                } else {
                    val carrierErr = intent.getIntExtra("errorCode", -1)
                    val reason = when (resultCode) {
                        SmsManager.RESULT_ERROR_GENERIC_FAILURE ->
                            "Carrier generic failure (code=$carrierErr — check SIM $simSlot balance/signal)"
                        SmsManager.RESULT_ERROR_NO_SERVICE -> "No cellular service on SIM $simSlot"
                        SmsManager.RESULT_ERROR_NULL_PDU -> "Null PDU error on SIM $simSlot"
                        SmsManager.RESULT_ERROR_RADIO_OFF -> "Radio/SIM $simSlot is off"
                        else -> "Send failed (result=$resultCode, carrier=$carrierErr)"
                    }
                    prefs.recordSimFailure(simSlot, reason)
                    api.reportSmsStatus(smsId, "failed", simSlot, reason)

                    if (prefs.isSimPausedByCircuit(simSlot)) {
                        GatewayForegroundService.postAlert(
                            context,
                            notificationId = 2100 + simSlot,
                            title = "SIM $simSlot Auto-Paused (3 Failures)",
                            body = "Check SIM $simSlot balance or signal, then reset circuit breaker in the app."
                        )
                    }
                }
            } finally {
                pendingResult.finish()
            }
        }
    }

    companion object {
        const val ACTION_SMS_SENT = "com.learnvow.gateway.SMS_SENT"
    }
}
