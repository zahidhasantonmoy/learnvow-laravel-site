package com.learnvow.gateway.service

import android.Manifest
import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.content.pm.PackageManager
import android.content.pm.ServiceInfo
import android.net.Uri
import android.os.BatteryManager
import android.os.Build
import android.os.IBinder
import androidx.core.app.NotificationCompat
import androidx.core.content.ContextCompat
import com.learnvow.gateway.MainActivity
import com.learnvow.gateway.data.GatewayApiClient
import com.learnvow.gateway.data.GatewayPrefs
import com.learnvow.gateway.parser.MfsSmsParser
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.Job
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.cancel
import kotlinx.coroutines.delay
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import kotlin.random.Random

class GatewayForegroundService : Service() {

    private val serviceScope = CoroutineScope(SupervisorJob() + Dispatchers.IO)
    private var mainLoopJob: Job? = null
    private var consecutiveBroadcastsSinceBreak = 0
    private lateinit var prefs: GatewayPrefs
    private lateinit var api: GatewayApiClient
    private lateinit var simHelper: SimManagerHelper

    override fun onCreate() {
        super.onCreate()
        prefs = GatewayPrefs(this)
        api = GatewayApiClient(prefs)
        simHelper = SimManagerHelper(this, prefs)
        ensureNotificationChannels(this)
    }

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        when (intent?.action) {
            ACTION_STOP -> {
                prefs.serviceRunning = false
                _isRunning.value = false
                prefs.appendLog("SYSTEM", "Gateway Service stopped", "Stopped by user.")
                stopForeground(STOP_FOREGROUND_REMOVE)
                stopSelf()
                return START_NOT_STICKY
            }

            ACTION_FLUSH_MFS -> {
                startAsForeground("Syncing bKash/Nagad SMS...")
                serviceScope.launch {
                    flushMfsQueue()
                    updateNotification()
                }
                ensureMainLoopRunning()
                return START_STICKY
            }

            ACTION_SYNC_INBOX -> {
                val hours = intent.getIntExtra(EXTRA_HOURS, 24)
                startAsForeground("Scanning inbox (last ${hours}h)...")
                serviceScope.launch {
                    val found = scanInboxForMfs(hours)
                    flushMfsQueue()
                    prefs.appendLog("MFS", "Inbox sync (${hours}h) complete", "Scanned & queued $found bKash/Nagad SMS.")
                    updateNotification()
                }
                ensureMainLoopRunning()
                return START_STICKY
            }

            else -> {
                startAsForeground("LearnVow Gateway active")
                prefs.serviceRunning = true
                _isRunning.value = true
                if (mainLoopJob?.isActive != true) {
                    prefs.appendLog("SYSTEM", "Gateway Service started", "OTP & MFS monitoring active.")
                    serviceScope.launch {
                        // Catch up any bKash/Nagad SMS that arrived while phone was restarting/offline
                        if (prefs.mfsEnabled) {
                            scanInboxForMfs(2)
                            flushMfsQueue()
                        }
                    }
                    ensureMainLoopRunning()
                }
                return START_STICKY
            }
        }
    }

    override fun onDestroy() {
        _isRunning.value = false
        mainLoopJob?.cancel()
        serviceScope.cancel()
        super.onDestroy()
    }

    private fun startAsForeground(statusText: String) {
        val notification = buildOngoingNotification(statusText)
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            startForeground(
                NOTIFICATION_ID_ONGOING,
                notification,
                ServiceInfo.FOREGROUND_SERVICE_TYPE_DATA_SYNC
            )
        } else {
            startForeground(NOTIFICATION_ID_ONGOING, notification)
        }
    }

    private fun ensureMainLoopRunning() {
        if (mainLoopJob?.isActive == true) return
        prefs.serviceRunning = true
        _isRunning.value = true

        mainLoopJob = serviceScope.launch {
            var lastHeartbeatAt = 0L
            while (isActive) {
                val now = System.currentTimeMillis()

                // 1. Heartbeat every 60s
                if (now - lastHeartbeatAt >= 60_000L) {
                    val (batteryPct, isCharging) = readBatteryStatus()
                    val ok = api.sendHeartbeat(batteryPct, isCharging)
                    if (ok) {
                        lastHeartbeatAt = now
                    }
                    updateNotification()
                }

                // 2. Flush any queued MFS SMS (offline resilience)
                if (prefs.mfsEnabled && prefs.getPendingMfsQueue().isNotEmpty()) {
                    flushMfsQueue()
                }

                // 3. Poll & send pending OTP SMS if enabled
                if (prefs.otpEnabled && prefs.gatewaySecret.isNotBlank()) {
                    processPendingOtpBatch()
                }

                val pollMs = prefs.pollingSeconds * 1000L
                delay(pollMs)
            }
        }
    }

    private suspend fun processPendingOtpBatch() {
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.SEND_SMS) != PackageManager.PERMISSION_GRANTED) {
            return
        }

        val (remoteOtpEnabled, jobs) = api.fetchPendingSms(limit = 5, includeBroadcast = prefs.broadcastEnabled)
        if (!remoteOtpEnabled || jobs.isEmpty()) return

        for ((index, job) in jobs.withIndex()) {
            if (!prefs.otpEnabled) break
            if (job.isBroadcast && !prefs.broadcastEnabled) continue

            val (sim, errorReason) = simHelper.pickNextEligibleSim(isBroadcast = job.isBroadcast)
            if (sim == null) {
                val reason = errorReason ?: "No eligible SIM available"
                prefs.appendLog(if (job.isBroadcast) "BROADCAST" else "OTP", "Cannot send #${job.id}", reason, isError = true)
                api.reportSmsStatus(job.id, "failed", null, reason)
                if (!job.isBroadcast) break else continue
            }

            try {
                simHelper.sendSms(job.id, job.phone, job.message, sim, isBroadcast = job.isBroadcast)
            } catch (e: Throwable) {
                val msg = e.message ?: "SmsManager exception"
                prefs.recordSimFailure(sim.slotNumber, msg)
                api.reportSmsStatus(job.id, "failed", sim.slotNumber, msg)
            }

            // Carrier anti-block pacing: slower 15-35s + 2m micro-break every 20 broadcasts; fast 4-8s for OTPs
            if (job.isBroadcast) {
                consecutiveBroadcastsSinceBreak++
                if (consecutiveBroadcastsSinceBreak >= 20) {
                    consecutiveBroadcastsSinceBreak = 0
                    prefs.appendLog("BROADCAST", "Anti-block micro-break (2 min)", "Paused briefly after 20 broadcasts to protect SIM.")
                    delay(120_000L)
                } else if (prefs.pacingEnabled) {
                    val minD = prefs.broadcastMinDelaySeconds
                    val maxD = prefs.broadcastMaxDelaySeconds.coerceAtLeast(minD)
                    val sleepSec = if (minD == maxD) minD else Random.nextInt(minD, maxD + 1)
                    delay(sleepSec * 1000L)
                }
            } else if (prefs.pacingEnabled && index < jobs.lastIndex) {
                val minD = prefs.minDelaySeconds
                val maxD = prefs.maxDelaySeconds.coerceAtLeast(minD)
                val sleepSec = if (minD == maxD) minD else Random.nextInt(minD, maxD + 1)
                delay(sleepSec * 1000L)
            }
        }
    }

    private fun scanInboxForMfs(hours: Int): Int {
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.READ_SMS) != PackageManager.PERMISSION_GRANTED) {
            return 0
        }
        val cutoff = System.currentTimeMillis() - hours * 60L * 60L * 1000L
        var found = 0
        try {
            contentResolver.query(
                Uri.parse("content://sms/inbox"),
                arrayOf("address", "body", "date"),
                "date >= ?",
                arrayOf(cutoff.toString()),
                "date DESC"
            )?.use { cursor ->
                val addrIdx = cursor.getColumnIndex("address")
                val bodyIdx = cursor.getColumnIndex("body")
                val dateIdx = cursor.getColumnIndex("date")
                while (cursor.moveToNext()) {
                    val addr = if (addrIdx >= 0) cursor.getString(addrIdx).orEmpty() else ""
                    val body = if (bodyIdx >= 0) cursor.getString(bodyIdx).orEmpty() else ""
                    val dateMs = if (dateIdx >= 0) cursor.getLong(dateIdx) else System.currentTimeMillis()
                    val parsed = MfsSmsParser.parse(addr, body) ?: continue
                    prefs.enqueueMfsSms(parsed, MfsSmsReceiver.formatIsoUtc(dateMs))
                    found++
                }
            }
        } catch (e: Throwable) {
            prefs.appendLog("MFS", "Inbox scan failed", e.message ?: "Permission error", isError = true)
        }
        return found
    }

    private fun flushMfsQueue() {
        val pending = prefs.getPendingMfsQueue()
        if (pending.isEmpty()) return

        for (item in pending) {
            val trxId = item.optString("trx_id")
            val (ok, status) = api.sendMfsWebhook(item)
            if (ok) {
                prefs.removeMfsFromQueue(trxId)
                prefs.totalMfsSynced += 1
                prefs.appendLog(
                    category = "MFS",
                    title = "Synced TrxID $trxId ($status)",
                    detail = "${item.optString("provider").uppercase()} ৳${item.optLong("amount_poisha") / 100}"
                )
            } else {
                prefs.appendLog(
                    category = "MFS",
                    title = "Retry queued for TrxID $trxId",
                    detail = "Server unreachable ($status) — will retry automatically.",
                    isError = true
                )
            }
        }
    }

    private fun readBatteryStatus(): Pair<Int, Boolean> {
        val intent = registerReceiver(null, IntentFilter(Intent.ACTION_BATTERY_CHANGED))
        val level = intent?.getIntExtra(BatteryManager.EXTRA_LEVEL, -1) ?: -1
        val scale = intent?.getIntExtra(BatteryManager.EXTRA_SCALE, 100) ?: 100
        val pct = if (level >= 0 && scale > 0) (level * 100 / scale).coerceIn(0, 100) else 100
        val status = intent?.getIntExtra(BatteryManager.EXTRA_STATUS, -1) ?: -1
        val charging = status == BatteryManager.BATTERY_STATUS_CHARGING || status == BatteryManager.BATTERY_STATUS_FULL
        return Pair(pct, charging)
    }

    private fun updateNotification() {
        val otpStr = if (prefs.otpEnabled) "OTP ON" else "OTP OFF"
        val mfsStr = if (prefs.mfsEnabled) "MFS ON" else "MFS OFF"
        val text = "$otpStr · $mfsStr · SIM1: ${prefs.sim1Balance} · SIM2: ${prefs.sim2Balance}"
        val nm = getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
        nm.notify(NOTIFICATION_ID_ONGOING, buildOngoingNotification(text))
    }

    private fun buildOngoingNotification(contentText: String): Notification {
        val openAppIntent = PendingIntent.getActivity(
            this,
            0,
            Intent(this, MainActivity::class.java),
            PendingIntent.FLAG_UPDATE_CURRENT or
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) PendingIntent.FLAG_IMMUTABLE else 0
        )

        return NotificationCompat.Builder(this, CHANNEL_SERVICE)
            .setSmallIcon(android.R.drawable.stat_notify_sync)
            .setContentTitle("LearnVow SMS & Payment Gateway")
            .setContentText(contentText)
            .setOngoing(true)
            .setOnlyAlertOnce(true)
            .setContentIntent(openAppIntent)
            .build()
    }

    companion object {
        const val ACTION_START = "com.learnvow.gateway.START"
        const val ACTION_STOP = "com.learnvow.gateway.STOP"
        const val ACTION_FLUSH_MFS = "com.learnvow.gateway.FLUSH_MFS"
        const val ACTION_SYNC_INBOX = "com.learnvow.gateway.SYNC_INBOX"
        const val EXTRA_HOURS = "hours"

        private const val CHANNEL_SERVICE = "channel_gateway_service"
        private const val CHANNEL_ALERTS = "channel_gateway_alerts"
        private const val NOTIFICATION_ID_ONGOING = 1001

        private val _isRunning = MutableStateFlow(false)
        val isRunning: StateFlow<Boolean> = _isRunning

        fun ensureNotificationChannels(context: Context) {
            if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
            val nm = context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager

            val svcChannel = NotificationChannel(
                CHANNEL_SERVICE,
                "Gateway Background Service",
                NotificationManager.IMPORTANCE_LOW
            ).apply {
                description = "Keeps LearnVow OTP & bKash/Nagad listener active in background."
            }

            val alertChannel = NotificationChannel(
                CHANNEL_ALERTS,
                "Balance & Failure Alerts",
                NotificationManager.IMPORTANCE_HIGH
            ).apply {
                description = "Alerts when SIM SMS balance is low or a SIM is auto-paused."
            }

            nm.createNotificationChannel(svcChannel)
            nm.createNotificationChannel(alertChannel)
        }

        fun postAlert(context: Context, notificationId: Int, title: String, body: String) {
            ensureNotificationChannels(context)
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU &&
                ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED
            ) {
                return
            }
            val nm = context.getSystemService(Context.NOTIFICATION_SERVICE) as NotificationManager
            val n = NotificationCompat.Builder(context, CHANNEL_ALERTS)
                .setSmallIcon(android.R.drawable.stat_sys_warning)
                .setContentTitle(title)
                .setContentText(body)
                .setStyle(NotificationCompat.BigTextStyle().bigText(body))
                .setAutoCancel(true)
                .build()
            nm.notify(notificationId, n)
        }
    }
}
