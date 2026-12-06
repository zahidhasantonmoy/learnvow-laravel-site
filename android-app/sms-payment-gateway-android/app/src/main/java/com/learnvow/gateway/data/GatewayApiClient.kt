package com.learnvow.gateway.data

import android.os.Build
import com.learnvow.gateway.crypto.HmacSigner
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import org.json.JSONObject
import java.util.concurrent.TimeUnit

data class PendingSmsJob(
    val id: Long,
    val phone: String,
    val message: String,
    val purpose: String,
    val priority: Int = 10,
) {
    val isBroadcast: Boolean
        get() = priority <= 1 || purpose == "admin_broadcast"
}

data class PingResult(
    val ok: Boolean,
    val message: String,
    val otpEnabled: Boolean = true,
    val mfsEnabled: Boolean = true,
)

class GatewayApiClient(private val prefs: GatewayPrefs) {
    private val jsonMedia = "application/json; charset=utf-8".toMediaType()
    private val client = OkHttpClient.Builder()
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(20, TimeUnit.SECONDS)
        .writeTimeout(20, TimeUnit.SECONDS)
        .build()

    private fun deviceLabel(): String = "${Build.MANUFACTURER} ${Build.MODEL}".trim()

    private fun signedRequest(method: String, path: String, bodyJson: String? = null): Request {
        val ts = System.currentTimeMillis() / 1000L
        val rawBody = if (method == "GET" || method == "HEAD") "" else (bodyJson ?: "{}")
        val sig = HmacSigner.sign(ts, rawBody, prefs.gatewaySecret)
        val url = "${prefs.serverUrl}/api/v1/gateway$path"

        val builder = Request.Builder()
            .url(url)
            .header("Accept", "application/json")
            .header("X-Gateway-Timestamp", ts.toString())
            .header("X-Gateway-Signature", sig)
            .header("X-Gateway-Device", deviceLabel())

        if (method == "GET") {
            builder.get()
        } else {
            builder.post(rawBody.toRequestBody(jsonMedia))
        }

        return builder.build()
    }

    fun ping(): PingResult {
        if (prefs.gatewaySecret.isBlank()) {
            return PingResult(false, "Gateway Secret is empty.")
        }
        return try {
            client.newCall(signedRequest("GET", "/ping")).execute().use { res ->
                val text = res.body?.string().orEmpty()
                if (!res.isSuccessful) {
                    return PingResult(false, "HTTP ${res.code}: $text")
                }
                val json = JSONObject(text)
                PingResult(
                    ok = json.optString("status") == "ok",
                    message = "Connected to ${json.optString("app", "LearnVow")} ✓",
                    otpEnabled = json.optBoolean("otp_enabled", true),
                    mfsEnabled = json.optBoolean("mfs_enabled", true),
                )
            }
        } catch (e: Exception) {
            PingResult(false, e.message ?: "Network error")
        }
    }

    fun sendHeartbeat(batteryPct: Int, isCharging: Boolean): Boolean {
        if (prefs.gatewaySecret.isBlank()) return false
        val body = JSONObject()
            .put("device_name", deviceLabel())
            .put("battery_pct", batteryPct)
            .put("is_charging", isCharging)
            .put("sim1_balance", prefs.sim1Balance)
            .put("sim2_balance", prefs.sim2Balance)
            .put("sim1_enabled", prefs.sim1Enabled)
            .put("sim2_enabled", prefs.sim2Enabled)
            .put("low_balance_threshold", prefs.lowBalanceThreshold)
            .toString()

        return try {
            client.newCall(signedRequest("POST", "/heartbeat", body)).execute().use { res ->
                if (res.isSuccessful) {
                    prefs.lastHeartbeatOkAt = System.currentTimeMillis()
                    true
                } else {
                    false
                }
            }
        } catch (_: Exception) {
            false
        }
    }

    fun fetchPendingSms(limit: Int = 5, includeBroadcast: Boolean = true): Pair<Boolean, List<PendingSmsJob>> {
        if (prefs.gatewaySecret.isBlank()) return Pair(false, emptyList())
        val bcFlag = if (includeBroadcast) 1 else 0
        return try {
            client.newCall(signedRequest("GET", "/sms/pending?limit=$limit&include_broadcast=$bcFlag")).execute().use { res ->
                if (!res.isSuccessful) return Pair(false, emptyList())
                val json = JSONObject(res.body?.string().orEmpty())
                val remoteOtpEnabled = json.optBoolean("otp_enabled", true)
                val arr = json.optJSONArray("data")
                val jobs = mutableListOf<PendingSmsJob>()
                if (arr != null) {
                    for (i in 0 until arr.length()) {
                        val o = arr.optJSONObject(i) ?: continue
                        jobs.add(
                            PendingSmsJob(
                                id = o.optLong("id"),
                                phone = o.optString("phone"),
                                message = o.optString("message"),
                                purpose = o.optString("purpose", "auth"),
                                priority = o.optInt("priority", 10),
                            )
                        )
                    }
                }
                Pair(remoteOtpEnabled, jobs)
            }
        } catch (_: Exception) {
            Pair(false, emptyList())
        }
    }

    fun reportSmsStatus(smsId: Long, status: String, simSlot: Int?, errorMessage: String? = null): Boolean {
        if (prefs.gatewaySecret.isBlank()) return false
        val body = JSONObject()
            .put("status", status)
            .apply {
                if (simSlot != null) put("sim_slot", simSlot)
                if (!errorMessage.isNullOrBlank()) put("error_message", errorMessage)
            }
            .toString()

        return try {
            client.newCall(signedRequest("POST", "/sms/$smsId/status", body)).execute().use { it.isSuccessful }
        } catch (_: Exception) {
            false
        }
    }

    fun sendMfsWebhook(payload: JSONObject): Pair<Boolean, String> {
        if (prefs.gatewaySecret.isBlank()) return Pair(false, "Missing secret")
        return try {
            client.newCall(signedRequest("POST", "/payments/sms-webhook", payload.toString())).execute().use { res ->
                val text = res.body?.string().orEmpty()
                if (res.isSuccessful) {
                    val status = try {
                        JSONObject(text).optString("status", "ok")
                    } catch (_: Exception) {
                        "ok"
                    }
                    Pair(true, status)
                } else if (res.code == 422) {
                    // Permanent validation rejection (e.g. untrusted sender) -> drop from retry queue
                    Pair(true, "rejected_422")
                } else {
                    Pair(false, "HTTP ${res.code}")
                }
            }
        } catch (e: Exception) {
            Pair(false, e.message ?: "Network error")
        }
    }
}
