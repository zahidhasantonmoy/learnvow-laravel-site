package com.learnvow.gateway.data

import android.content.Context
import android.content.SharedPreferences
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import com.learnvow.gateway.parser.ParsedMfsSms
import org.json.JSONArray
import org.json.JSONObject
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

data class ActivityLogEntry(
    val timestamp: Long,
    val category: String, // "OTP" | "MFS" | "BALANCE" | "SYSTEM"
    val title: String,
    val detail: String,
    val isError: Boolean = false,
)

class GatewayPrefs(context: Context) {
    private val appContext = context.applicationContext
    private val prefs: SharedPreferences = appContext.getSharedPreferences("learnvow_gateway_prefs", Context.MODE_PRIVATE)
    private val securePrefs: SharedPreferences = try {
        val key = MasterKey.Builder(appContext)
            .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
            .build()
        EncryptedSharedPreferences.create(
            appContext,
            "learnvow_gateway_secure",
            key,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
        )
    } catch (_: Throwable) {
        appContext.getSharedPreferences("learnvow_gateway_secure_fallback", Context.MODE_PRIVATE)
    }

    var serverUrl: String
        get() = prefs.getString("server_url", "https://vynixcore.top")?.trim()?.trimEnd('/') ?: "https://vynixcore.top"
        set(v) = prefs.edit().putString("server_url", v.trim().trimEnd('/')).apply()

    var gatewaySecret: String
        get() = securePrefs.getString("gateway_secret", "")?.trim() ?: ""
        set(v) = securePrefs.edit().putString("gateway_secret", v.trim()).apply()

    var setupCompleted: Boolean
        get() = prefs.getBoolean("setup_completed", false)
        set(v) = prefs.edit().putBoolean("setup_completed", v).apply()

    var serviceRunning: Boolean
        get() = prefs.getBoolean("service_running", false)
        set(v) = prefs.edit().putBoolean("service_running", v).apply()

    var pollingSeconds: Int
        get() = prefs.getInt("polling_seconds", 4).coerceIn(3, 60)
        set(v) = prefs.edit().putInt("polling_seconds", v.coerceIn(3, 60)).apply()

    // Independent Master Toggles
    var otpEnabled: Boolean
        get() = prefs.getBoolean("otp_enabled", true)
        set(v) = prefs.edit().putBoolean("otp_enabled", v).apply()

    var mfsEnabled: Boolean
        get() = prefs.getBoolean("mfs_enabled", true)
        set(v) = prefs.edit().putBoolean("mfs_enabled", v).apply()

    var broadcastEnabled: Boolean
        get() = prefs.getBoolean("broadcast_enabled", true)
        set(v) = prefs.edit().putBoolean("broadcast_enabled", v).apply()

    // Dual-SIM Controls
    var sim1Enabled: Boolean
        get() = prefs.getBoolean("sim1_enabled", true)
        set(v) = prefs.edit().putBoolean("sim1_enabled", v).apply()

    var sim2Enabled: Boolean
        get() = prefs.getBoolean("sim2_enabled", false)
        set(v) = prefs.edit().putBoolean("sim2_enabled", v).apply()

    var dualSimRoundRobin: Boolean
        get() = prefs.getBoolean("dual_sim_round_robin", true)
        set(v) = prefs.edit().putBoolean("dual_sim_round_robin", v).apply()

    var lastUsedSimSlot: Int
        get() = prefs.getInt("last_used_sim_slot", 2)
        set(v) = prefs.edit().putInt("last_used_sim_slot", v).apply()

    // Human-like Pacing & Caps
    var pacingEnabled: Boolean
        get() = prefs.getBoolean("pacing_enabled", true)
        set(v) = prefs.edit().putBoolean("pacing_enabled", v).apply()

    var minDelaySeconds: Int
        get() = prefs.getInt("min_delay_sec", 4).coerceIn(1, 60)
        set(v) = prefs.edit().putInt("min_delay_sec", v.coerceIn(1, 60)).apply()

    var maxDelaySeconds: Int
        get() = prefs.getInt("max_delay_sec", 8).coerceIn(minDelaySeconds, 120)
        set(v) = prefs.edit().putInt("max_delay_sec", v.coerceIn(minDelaySeconds, 120)).apply()

    var hourlyCapPerSim: Int
        get() = prefs.getInt("hourly_cap_per_sim", 15).coerceIn(1, 500)
        set(v) = prefs.edit().putInt("hourly_cap_per_sim", v.coerceIn(1, 500)).apply()

    var dailyCapPerSim: Int
        get() = prefs.getInt("daily_cap_per_sim", 80).coerceIn(1, 5000)
        set(v) = prefs.edit().putInt("daily_cap_per_sim", v.coerceIn(1, 5000)).apply()

    // Broadcast Anti-Block Protection (separate slower pacing + OTP reserve)
    var broadcastMinDelaySeconds: Int
        get() = prefs.getInt("bc_min_delay_sec", 15).coerceIn(5, 180)
        set(v) = prefs.edit().putInt("bc_min_delay_sec", v.coerceIn(5, 180)).apply()

    var broadcastMaxDelaySeconds: Int
        get() = prefs.getInt("bc_max_delay_sec", 35).coerceIn(broadcastMinDelaySeconds, 300)
        set(v) = prefs.edit().putInt("bc_max_delay_sec", v.coerceIn(broadcastMinDelaySeconds, 300)).apply()

    var broadcastDailyCapPerSim: Int
        get() = prefs.getInt("bc_daily_cap_per_sim", 40).coerceIn(1, 500)
        set(v) = prefs.edit().putInt("bc_daily_cap_per_sim", v.coerceIn(1, 500)).apply()

    var otpBalanceReserve: Int
        get() = prefs.getInt("otp_balance_reserve", 20).coerceIn(0, 500)
        set(v) = prefs.edit().putInt("otp_balance_reserve", v.coerceIn(0, 500)).apply()

    // Per-SIM SMS Balance & Warning Threshold
    var sim1Balance: Int
        get() = prefs.getInt("sim1_balance", 0).coerceAtLeast(0)
        set(v) = prefs.edit().putInt("sim1_balance", v.coerceAtLeast(0)).apply()

    var sim2Balance: Int
        get() = prefs.getInt("sim2_balance", 0).coerceAtLeast(0)
        set(v) = prefs.edit().putInt("sim2_balance", v.coerceAtLeast(0)).apply()

    var lowBalanceThreshold: Int
        get() = prefs.getInt("low_balance_threshold", 50).coerceIn(1, 10000)
        set(v) = prefs.edit().putInt("low_balance_threshold", v.coerceIn(1, 10000)).apply()

    // Circuit Breaker (auto-pause SIM after 3 consecutive failures)
    var sim1ConsecutiveFailures: Int
        get() = prefs.getInt("sim1_failures", 0)
        set(v) = prefs.edit().putInt("sim1_failures", v).apply()

    var sim2ConsecutiveFailures: Int
        get() = prefs.getInt("sim2_failures", 0)
        set(v) = prefs.edit().putInt("sim2_failures", v).apply()

    var sim1CircuitPaused: Boolean
        get() = prefs.getBoolean("sim1_circuit_paused", false)
        set(v) = prefs.edit().putBoolean("sim1_circuit_paused", v).apply()

    var sim2CircuitPaused: Boolean
        get() = prefs.getBoolean("sim2_circuit_paused", false)
        set(v) = prefs.edit().putBoolean("sim2_circuit_paused", v).apply()

    // Live Stats
    var lastHeartbeatOkAt: Long
        get() = prefs.getLong("last_heartbeat_ok_at", 0L)
        set(v) = prefs.edit().putLong("last_heartbeat_ok_at", v).apply()

    var totalOtpSent: Int
        get() = prefs.getInt("total_otp_sent", 0)
        set(v) = prefs.edit().putInt("total_otp_sent", v).apply()

    var totalBroadcastSent: Int
        get() = prefs.getInt("total_broadcast_sent", 0)
        set(v) = prefs.edit().putInt("total_broadcast_sent", v).apply()

    var totalMfsSynced: Int
        get() = prefs.getInt("total_mfs_synced", 0)
        set(v) = prefs.edit().putInt("total_mfs_synced", v).apply()

    fun getSimBalance(slot: Int): Int = if (slot == 1) sim1Balance else sim2Balance

    fun addSimBalance(slot: Int, delta: Int) {
        if (delta <= 0) return
        val newBal = getSimBalance(slot) + delta
        if (slot == 1) {
            sim1Balance = newBal
            sim1CircuitPaused = false
            sim1ConsecutiveFailures = 0
        } else {
            sim2Balance = newBal
            sim2CircuitPaused = false
            sim2ConsecutiveFailures = 0
        }
        appendLog("BALANCE", "SIM $slot +$delta SMS added", "New remaining balance: $newBal SMS")
    }

    fun deductSimBalance(slot: Int, segments: Int): Int {
        val current = getSimBalance(slot)
        val remaining = (current - segments.coerceAtLeast(1)).coerceAtLeast(0)
        if (slot == 1) sim1Balance = remaining else sim2Balance = remaining
        appendLog("BALANCE", "SIM $slot -$segments SMS used", "Remaining: $remaining SMS", remaining <= lowBalanceThreshold)
        return remaining
    }

    fun recordSimSendTimestamp(slot: Int) {
        val now = System.currentTimeMillis()
        val key = "sim${slot}_send_timestamps"
        val arr = JSONArray(prefs.getString(key, "[]") ?: "[]")
        val cutoff = now - 24 * 60 * 60 * 1000L
        val fresh = JSONArray()
        for (i in 0 until arr.length()) {
            val ts = arr.optLong(i, 0L)
            if (ts >= cutoff) fresh.put(ts)
        }
        fresh.put(now)
        prefs.edit().putString(key, fresh.toString()).apply()
    }

    fun getSimCounts(slot: Int): Pair<Int, Int> {
        val now = System.currentTimeMillis()
        val hourCutoff = now - 60 * 60 * 1000L
        val dayCutoff = now - 24 * 60 * 60 * 1000L
        val key = "sim${slot}_send_timestamps"
        val arr = JSONArray(prefs.getString(key, "[]") ?: "[]")
        var hourly = 0
        var daily = 0
        for (i in 0 until arr.length()) {
            val ts = arr.optLong(i, 0L)
            if (ts >= dayCutoff) daily++
            if (ts >= hourCutoff) hourly++
        }
        return Pair(hourly, daily)
    }

    fun isSimPausedByCircuit(slot: Int): Boolean = if (slot == 1) sim1CircuitPaused else sim2CircuitPaused

    fun recordSimSuccess(slot: Int, isBroadcast: Boolean = false) {
        if (slot == 1) {
            sim1ConsecutiveFailures = 0
            sim1CircuitPaused = false
        } else {
            sim2ConsecutiveFailures = 0
            sim2CircuitPaused = false
        }
        if (isBroadcast) {
            totalBroadcastSent += 1
            recordSimBroadcastTimestamp(slot)
        } else {
            totalOtpSent += 1
        }
        recordSimSendTimestamp(slot)
    }

    fun recordSimBroadcastTimestamp(slot: Int) {
        val now = System.currentTimeMillis()
        val key = "sim${slot}_bc_timestamps"
        val arr = JSONArray(prefs.getString(key, "[]") ?: "[]")
        val cutoff = now - 24 * 60 * 60 * 1000L
        val fresh = JSONArray()
        for (i in 0 until arr.length()) {
            val ts = arr.optLong(i, 0L)
            if (ts >= cutoff) fresh.put(ts)
        }
        fresh.put(now)
        prefs.edit().putString(key, fresh.toString()).apply()
    }

    fun getSimBroadcastDailyCount(slot: Int): Int {
        val cutoff = System.currentTimeMillis() - 24 * 60 * 60 * 1000L
        val arr = JSONArray(prefs.getString("sim${slot}_bc_timestamps", "[]") ?: "[]")
        var count = 0
        for (i in 0 until arr.length()) {
            if (arr.optLong(i, 0L) >= cutoff) count++
        }
        return count
    }

    fun recordSimFailure(slot: Int, reason: String) {
        val count = (if (slot == 1) sim1ConsecutiveFailures else sim2ConsecutiveFailures) + 1
        if (slot == 1) {
            sim1ConsecutiveFailures = count
            if (count >= 3) sim1CircuitPaused = true
        } else {
            sim2ConsecutiveFailures = count
            if (count >= 3) sim2CircuitPaused = true
        }
        val pausedNote = if (count >= 3) " — SIM $slot AUTO-PAUSED (check balance)" else ""
        appendLog("OTP", "SIM $slot send failed ($count/3)$pausedNote", reason, isError = true)
    }

    fun resetCircuitBreakers() {
        sim1ConsecutiveFailures = 0
        sim2ConsecutiveFailures = 0
        sim1CircuitPaused = false
        sim2CircuitPaused = false
        appendLog("SYSTEM", "Circuit breakers reset", "Both SIM failure counters cleared.")
    }

    // Activity Logs (latest 150)
    @Synchronized
    fun appendLog(category: String, title: String, detail: String, isError: Boolean = false) {
        val arr = JSONArray(prefs.getString("activity_logs", "[]") ?: "[]")
        val obj = JSONObject()
            .put("ts", System.currentTimeMillis())
            .put("cat", category)
            .put("title", title)
            .put("detail", detail)
            .put("err", isError)

        val next = JSONArray()
        next.put(obj)
        val max = minOf(arr.length(), 149)
        for (i in 0 until max) {
            next.put(arr.get(i))
        }
        prefs.edit().putString("activity_logs", next.toString()).apply()
    }

    fun getLogs(categoryFilter: String = "ALL"): List<ActivityLogEntry> {
        val arr = JSONArray(prefs.getString("activity_logs", "[]") ?: "[]")
        val list = mutableListOf<ActivityLogEntry>()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            val cat = o.optString("cat", "SYSTEM")
            if (categoryFilter == "ALL" || cat == categoryFilter) {
                list.add(
                    ActivityLogEntry(
                        timestamp = o.optLong("ts", 0L),
                        category = cat,
                        title = o.optString("title", ""),
                        detail = o.optString("detail", ""),
                        isError = o.optBoolean("err", false),
                    )
                )
            }
        }
        return list
    }

    // Offline MFS Retry Queue (zero lost bKash/Nagad payments)
    @Synchronized
    fun enqueueMfsSms(parsed: ParsedMfsSms, receivedAtIso: String) {
        val arr = JSONArray(prefs.getString("mfs_retry_queue", "[]") ?: "[]")
        for (i in 0 until arr.length()) {
            if (arr.optJSONObject(i)?.optString("trx_id") == parsed.trxId) return
        }
        arr.put(
            JSONObject()
                .put("provider", parsed.provider)
                .put("sender_address", parsed.senderAddress)
                .put("trx_id", parsed.trxId)
                .put("amount_poisha", parsed.amountPoisha)
                .put("sender_number", parsed.senderNumber ?: "")
                .put("raw_body", parsed.rawBody)
                .put("received_at", receivedAtIso)
        )
        prefs.edit().putString("mfs_retry_queue", arr.toString()).apply()
    }

    @Synchronized
    fun getPendingMfsQueue(): List<JSONObject> {
        val arr = JSONArray(prefs.getString("mfs_retry_queue", "[]") ?: "[]")
        return (0 until arr.length()).mapNotNull { arr.optJSONObject(it) }
    }

    @Synchronized
    fun removeMfsFromQueue(trxId: String) {
        val arr = JSONArray(prefs.getString("mfs_retry_queue", "[]") ?: "[]")
        val next = JSONArray()
        for (i in 0 until arr.length()) {
            val o = arr.optJSONObject(i) ?: continue
            if (o.optString("trx_id") != trxId) next.put(o)
        }
        prefs.edit().putString("mfs_retry_queue", next.toString()).apply()
    }

    companion object {
        fun formatTime(ts: Long): String {
            if (ts <= 0L) return "Never"
            return SimpleDateFormat("dd MMM, hh:mm:ss a", Locale.getDefault()).format(Date(ts))
        }
    }
}
