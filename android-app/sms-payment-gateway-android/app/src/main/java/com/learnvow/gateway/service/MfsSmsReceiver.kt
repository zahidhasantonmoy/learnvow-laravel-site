package com.learnvow.gateway.service

import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.provider.Telephony
import androidx.core.content.ContextCompat
import com.learnvow.gateway.data.GatewayPrefs
import com.learnvow.gateway.parser.MfsSmsParser
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale
import java.util.TimeZone

class MfsSmsReceiver : BroadcastReceiver() {
    override fun onReceive(context: Context, intent: Intent) {
        if (intent.action != Telephony.Sms.Intents.SMS_RECEIVED_ACTION) return

        val prefs = GatewayPrefs(context)
        if (!prefs.mfsEnabled) return

        val messages = Telephony.Sms.Intents.getMessagesFromIntent(intent)
        if (messages.isNullOrEmpty()) return

        // Group multipart SMS chunks by originating address
        val grouped = LinkedHashMap<String, StringBuilder>()
        var timestamp = System.currentTimeMillis()
        for (msg in messages) {
            val sender = msg.displayOriginatingAddress ?: msg.originatingAddress ?: continue
            grouped.getOrPut(sender) { StringBuilder() }.append(msg.messageBody.orEmpty())
            if (msg.timestampMillis > 0L) {
                timestamp = msg.timestampMillis
            }
        }

        val iso = formatIsoUtc(timestamp)
        var enqueuedAny = false

        for ((sender, bodyBuilder) in grouped) {
            val body = bodyBuilder.toString()
            val parsed = MfsSmsParser.parse(sender, body) ?: continue
            prefs.enqueueMfsSms(parsed, iso)
            prefs.appendLog(
                category = "MFS",
                title = "${parsed.provider.uppercase()} SMS captured (৳${parsed.amountPoisha / 100})",
                detail = "TrxID: ${parsed.trxId} from ${parsed.senderNumber ?: sender}"
            )
            enqueuedAny = true
        }

        if (enqueuedAny && prefs.gatewaySecret.isNotBlank()) {
            val flushIntent = Intent(context, GatewayForegroundService::class.java).apply {
                action = GatewayForegroundService.ACTION_FLUSH_MFS
            }
            try {
                ContextCompat.startForegroundService(context, flushIntent)
            } catch (_: Throwable) {
                // Service will flush on next cycle if startForegroundService is restricted
            }
        }
    }

    companion object {
        fun formatIsoUtc(millis: Long): String {
            val sdf = SimpleDateFormat("yyyy-MM-dd'T'HH:mm:ss'Z'", Locale.US)
            sdf.timeZone = TimeZone.getTimeZone("UTC")
            return sdf.format(Date(millis))
        }
    }
}
