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
    val countryIso: String = "bd",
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
                    countryIso = it.countryIso?.lowercase() ?: "bd",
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
     * - Remaining SMS balance > 0
     * - Per-SIM hourly & daily caps
     * - 3-strike circuit breaker auto-pause
     */
    fun pickNextEligibleSim(isBroadcast: Boolean = false): Pair<SimSlotInfo?, String?> {
        val sims = detectActiveSims()
        val eligible = mutableListOf<SimSlotInfo>()

        val candidates = if (sims.isNotEmpty()) {
            sims
        } else {
            listOf(SimSlotInfo(1, SubscriptionManager.getDefaultSmsSubscriptionId(), "Default SIM"))
        }

        for (sim in candidates) {
            val enabled = if (sim.slotNumber == 1) prefs.sim1Enabled else prefs.sim2Enabled
            if (!enabled) continue
            if (prefs.isSimPausedByCircuit(sim.slotNumber)) continue

            val balance = prefs.getSimBalance(sim.slotNumber)
            if (balance <= 0) continue

            // Protect OTP reserve & daily broadcast cap from bulk broadcasts
            if (isBroadcast) {
                if (balance <= prefs.otpBalanceReserve) continue
                if (prefs.getSimBroadcastDailyCount(sim.slotNumber) >= prefs.broadcastDailyCapPerSim) continue
            }

            val (hourly, daily) = prefs.getSimCounts(sim.slotNumber)
            if (hourly >= prefs.hourlyCapPerSim) continue
            if (daily >= prefs.dailyCapPerSim) continue

            eligible.add(sim)
        }

        if (eligible.isEmpty()) {
            val msg = if (isBroadcast) {
                "No eligible SIM for broadcast (check SIM toggle, OTP reserve > ${prefs.otpBalanceReserve}, or daily broadcast cap ${prefs.broadcastDailyCapPerSim}/SIM)."
            } else {
                "No eligible SIM (check SIM toggle, balance > 0, caps, or circuit breaker)."
            }
            return Pair(null, msg)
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

    /**
     * On Bangladeshi SIMs (especially Teletalk / Samsung / older Android devices),
     * local 11-digit format (01XXXXXXXXX) avoids carrier SYSTEM_ERR on +880 prefixes.
     */
    fun formatDialableDestination(phone: String, countryIso: String): String {
        val cleaned = phone.trim().replace(" ", "").replace("-", "")
        if (countryIso == "bd" && cleaned.startsWith("+8801") && cleaned.length == 14) {
            return "0" + cleaned.substring(4)
        }
        if (countryIso == "bd" && cleaned.startsWith("8801") && cleaned.length == 13) {
            return "0" + cleaned.substring(3)
        }
        return cleaned
    }

    private fun resolveSmsManager(sim: SimSlotInfo): SmsManager {
        val validSub = sim.subscriptionId != SubscriptionManager.INVALID_SUBSCRIPTION_ID && sim.subscriptionId > 0
        return if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            val base = context.getSystemService(SmsManager::class.java)
            if (validSub) base.createForSubscriptionId(sim.subscriptionId) else base
        } else {
            @Suppress("DEPRECATION")
            if (validSub) SmsManager.getSmsManagerForSubscriptionId(sim.subscriptionId) else SmsManager.getDefault()
        }
    }

    fun sendSms(smsId: Long, phone: String, message: String, sim: SimSlotInfo, isBroadcast: Boolean = false): Int {
        val smsManager = resolveSmsManager(sim)
        val destination = formatDialableDestination(phone, sim.countryIso)
        val parts = smsManager.divideMessage(message)
        val segmentCount = parts.size.coerceAtLeast(1)

        // Explicit component Intent ensures true resultCode (-1 / 1 / etc.) on Samsung, Oppo, Xiaomi & Android 7-15
        val sentIntent = Intent(context, SmsSentReceiver::class.java).apply {
            action = SmsSentReceiver.ACTION_SMS_SENT
            putExtra("sms_id", smsId)
            putExtra("sim_slot", sim.slotNumber)
            putExtra("segments", segmentCount)
            putExtra("phone", destination)
            putExtra("is_broadcast", isBroadcast)
        }

        val pendingFlags = PendingIntent.FLAG_UPDATE_CURRENT or
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) PendingIntent.FLAG_MUTABLE else 0

        val sentPi = PendingIntent.getBroadcast(
            context,
            ((smsId * 31 + sim.slotNumber) % Int.MAX_VALUE).toInt(),
            sentIntent,
            pendingFlags
        )

        if (parts.size == 1) {
            smsManager.sendTextMessage(destination, null, message, sentPi, null)
        } else {
            val sentIntents = ArrayList<PendingIntent>(parts.size).apply {
                add(sentPi)
                for (i in 1 until parts.size) {
                    add(
                        PendingIntent.getBroadcast(
                            context,
                            ((smsId * 31 + i + 10) % Int.MAX_VALUE).toInt(),
                            Intent(context, SmsSentReceiver::class.java).apply {
                                action = "com.learnvow.gateway.SMS_SENT_PART"
                            },
                            pendingFlags
                        )
                    )
                }
            }
            smsManager.sendMultipartTextMessage(destination, null, parts, sentIntents, null)
        }

        return segmentCount
    }
}
