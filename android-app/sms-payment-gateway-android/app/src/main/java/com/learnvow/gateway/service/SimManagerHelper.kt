package com.learnvow.gateway.service

import android.Manifest
import android.annotation.SuppressLint
import android.app.PendingIntent
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.os.Build
import android.telephony.SmsManager
import android.telephony.SubscriptionManager
import androidx.core.content.ContextCompat
import com.learnvow.gateway.data.GatewayPrefs

data class SimSlotInfo(
    val slotNumber: Int, // 1 or 2
    val subscriptionId: Int,
    val carrierName: String,
)

class SimManagerHelper(private val context: Context, private val prefs: GatewayPrefs) {

    @SuppressLint("MissingPermission")
    fun detectActiveSims(): List<SimSlotInfo> {
        if (ContextCompat.checkSelfPermission(context, Manifest.permission.READ_PHONE_STATE) != PackageManager.PERMISSION_GRANTED) {
            return emptyList()
        }
        return try {
            val sm = context.getSystemService(Context.TELEPHONY_SUBSCRIPTION_SERVICE) as? SubscriptionManager
                ?: return emptyList()
            val infos = sm.activeSubscriptionInfoList ?: emptyList()
            infos.sortedBy { it.simSlotIndex }.map {
                SimSlotInfo(
                    slotNumber = it.simSlotIndex + 1,
                    subscriptionId = it.subscriptionId,
                    carrierName = (it.carrierName?.toString()?.takeIf { n -> n.isNotBlank() } ?: "SIM ${it.simSlotIndex + 1}"),
                )
            }
        } catch (_: Throwable) {
            emptyList()
        }
    }

    /**
     * Selects the best available SIM slot respecting:
     * - User's SIM 1 / SIM 2 enable toggles
     * - Dual-SIM Round-Robin toggle
     * - Remaining SMS balance > 0 (if balance tracking has been initialized or >0)
     * - Per-SIM hourly & daily caps
     * - 3-strike circuit breaker auto-pause
     */
    fun pickNextEligibleSim(): Pair<SimSlotInfo?, String?> {
        val sims = detectActiveSims()
        val eligible = mutableListOf<SimSlotInfo>()

        val candidates = if (sims.isNotEmpty()) {
            sims
        } else {
            // Fallback single default SIM if READ_PHONE_STATE unavailable
            listOf(SimSlotInfo(1, SubscriptionManager.getDefaultSmsSubscriptionId(), "Default SIM"))
        }

        for (sim in candidates) {
            val enabled = if (sim.slotNumber == 1) prefs.sim1Enabled else prefs.sim2Enabled
            if (!enabled) continue
            if (prefs.isSimPausedByCircuit(sim.slotNumber)) continue
            if (prefs.getSimBalance(sim.slotNumber) <= 0) continue

            val (hourly, daily) = prefs.getSimCounts(sim.slotNumber)
            if (hourly >= prefs.hourlyCapPerSim) continue
            if (daily >= prefs.dailyCapPerSim) continue

            eligible.add(sim)
        }

        if (eligible.isEmpty()) {
            return Pair(null, "No eligible SIM (check SIM toggle, balance > 0, caps, or circuit breaker).")
        }

        val chosen = if (prefs.dualSimRoundRobin && eligible.size >= 2) {
            val preferredSlot = if (prefs.lastUsedSimSlot == 1) 2 else 1
            eligible.firstOrNull { it.slotNumber == preferredSlot } ?: eligible.first()
        } else {
            eligible.first()
        }

        prefs.lastUsedSimSlot = chosen.slotNumber
        return Pair(chosen, null)
    }

    fun sendSms(smsId: Long, phone: String, message: String, sim: SimSlotInfo): Int {
        val smsManager = if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            context.getSystemService(SmsManager::class.java).createForSubscriptionId(sim.subscriptionId)
        } else {
            @Suppress("DEPRECATION")
            SmsManager.getSmsManagerForSubscriptionId(sim.subscriptionId)
        }

        val parts = smsManager.divideMessage(message)
        val segmentCount = parts.size.coerceAtLeast(1)

        val sentIntent = Intent(SmsSentReceiver.ACTION_SMS_SENT).apply {
            setPackage(context.packageName)
            putExtra("sms_id", smsId)
            putExtra("sim_slot", sim.slotNumber)
            putExtra("segments", segmentCount)
            putExtra("phone", phone)
        }

        val pendingFlags = PendingIntent.FLAG_UPDATE_CURRENT or
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) PendingIntent.FLAG_MUTABLE else 0

        val sentPi = PendingIntent.getBroadcast(
            context,
            (smsId % Int.MAX_VALUE).toInt(),
            sentIntent,
            pendingFlags
        )

        if (parts.size == 1) {
            smsManager.sendTextMessage(phone, null, message, sentPi, null)
        } else {
            val sentIntents = ArrayList<PendingIntent>(parts.size).apply {
                add(sentPi)
                for (i in 1 until parts.size) {
                    add(
                        PendingIntent.getBroadcast(
                            context,
                            ((smsId * 10 + i) % Int.MAX_VALUE).toInt(),
                            Intent("com.learnvow.gateway.SMS_SENT_PART").setPackage(context.packageName),
                            pendingFlags
                        )
                    )
                }
            }
            smsManager.sendMultipartTextMessage(phone, null, parts, sentIntents, null)
        }

        return segmentCount
    }
}
