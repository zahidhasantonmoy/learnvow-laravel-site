package com.learnvow.gateway.ui

import android.Manifest
import android.annotation.SuppressLint
import android.content.ComponentName
import android.content.Context
import android.content.Intent
import android.content.pm.PackageManager
import android.net.Uri
import android.os.Build
import android.os.PowerManager
import android.provider.Settings
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.ContextCompat
import com.learnvow.gateway.data.GatewayApiClient
import com.learnvow.gateway.data.GatewayPrefs
import com.learnvow.gateway.service.GatewayForegroundService
import com.learnvow.gateway.service.SimManagerHelper
import com.learnvow.gateway.ui.theme.*
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

fun requiredRuntimePermissions(): List<String> {
    val list = mutableListOf(
        Manifest.permission.SEND_SMS,
        Manifest.permission.RECEIVE_SMS,
        Manifest.permission.READ_SMS,
        Manifest.permission.READ_PHONE_STATE,
    )
    if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU) {
        list.add(Manifest.permission.POST_NOTIFICATIONS)
    }
    return list
}

fun openAppInfoSettings(context: Context) {
    val intent = Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS).apply {
        data = Uri.fromParts("package", context.packageName, null)
        addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
    }
    context.startActivity(intent)
}

@SuppressLint("BatteryLife")
fun requestIgnoreBatteryOptimizations(context: Context) {
    if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M) return
    try {
        val intent = Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS).apply {
            data = Uri.parse("package:${context.packageName}")
            addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
        }
        context.startActivity(intent)
    } catch (_: Throwable) {
        openAppInfoSettings(context)
    }
}

fun openDeviceAutoStartSettings(context: Context) {
    val candidates = listOf(
        // Samsung One UI (Device Care / Battery)
        ComponentName("com.samsung.android.lool", "com.samsung.android.sm.battery.ui.BatteryActivity"),
        ComponentName("com.samsung.android.sm", "com.samsung.android.sm.battery.ui.BatteryActivity"),
        // Oppo / Realme / OnePlus (ColorOS)
        ComponentName("com.coloros.safecenter", "com.coloros.safecenter.permission.startup.StartupAppListActivity"),
        ComponentName("com.oppo.safe", "com.oppo.safe.permission.startup.StartupAppListActivity"),
        ComponentName("com.coloros.safecenter", "com.coloros.safecenter.startupapp.StartupAppListActivity"),
        ComponentName("com.oplus.battery", "com.oplus.powermanager.fuelgaue.PowerUsageModelActivity"),
        // Xiaomi / Redmi / Poco (MIUI / HyperOS)
        ComponentName("com.miui.securitycenter", "com.miui.permcenter.autostart.AutoStartManagementActivity"),
        // Vivo (FuntouchOS)
        ComponentName("com.vivo.permissionmanager", "com.vivo.permissionmanager.activity.BgStartUpManagerActivity"),
        // Huawei / Honor
        ComponentName("com.huawei.systemmanager", "com.huawei.systemmanager.startupmgr.ui.StartupNormalAppListActivity"),
    )
    for (cn in candidates) {
        try {
            val intent = Intent().apply {
                component = cn
                addFlags(Intent.FLAG_ACTIVITY_NEW_TASK)
            }
            context.startActivity(intent)
            return
        } catch (_: Throwable) {
            // Try next vendor screen
        }
    }
    openAppInfoSettings(context)
}

fun isBatteryOptimizationIgnored(context: Context): Boolean {
    if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M) return true
    val pm = context.getSystemService(Context.POWER_SERVICE) as? PowerManager ?: return false
    return pm.isIgnoringBatteryOptimizations(context.packageName)
}

@Composable
fun SetupWizardScreen(
    prefs: GatewayPrefs,
    onCompleted: () -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var step by remember { mutableIntStateOf(1) }
    var refreshTick by remember { mutableIntStateOf(0) }

    val permissions = remember { requiredRuntimePermissions() }
    val permLauncher = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.RequestMultiplePermissions()
    ) {
        refreshTick++
    }

    var serverUrl by remember { mutableStateOf(prefs.serverUrl) }
    var secret by remember { mutableStateOf(prefs.gatewaySecret) }
    var pingTesting by remember { mutableStateOf(false) }
    var pingOk by remember { mutableStateOf(false) }
    var pingMessage by remember { mutableStateOf("") }

    var sim1Enabled by remember { mutableStateOf(prefs.sim1Enabled) }
    var sim2Enabled by remember { mutableStateOf(prefs.sim2Enabled) }
    var sim1BalText by remember { mutableStateOf(if (prefs.sim1Balance > 0) prefs.sim1Balance.toString() else "500") }
    var sim2BalText by remember { mutableStateOf(prefs.sim2Balance.toString()) }

    val grantedMap = remember(refreshTick) {
        permissions.associateWith {
            ContextCompat.checkSelfPermission(context, it) == PackageManager.PERMISSION_GRANTED
        }
    }
    val allPermissionsGranted = grantedMap.values.all { it }
    val batteryOk = remember(refreshTick) { isBatteryOptimizationIgnored(context) }

    Scaffold(
        containerColor = PaperBg,
        bottomBar = {
            Surface(
                color = CardSurface,
                tonalElevation = 2.dp,
                border = BorderStroke(1.dp, SoftBorder)
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(horizontal = 20.dp, vertical = 14.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    if (step > 1) {
                        OutlinedButton(onClick = { step-- }) {
                            Text("Back")
                        }
                    } else {
                        Spacer(Modifier.width(1.dp))
                    }

                    if (step < 4) {
                        Button(
                            onClick = {
                                if (step == 3) {
                                    prefs.serverUrl = serverUrl
                                    prefs.gatewaySecret = secret
                                }
                                step++
                                refreshTick++
                            },
                            colors = ButtonDefaults.buttonColors(containerColor = ForestGreen),
                            enabled = when (step) {
                                3 -> serverUrl.isNotBlank() && secret.isNotBlank()
                                else -> true
                            }
                        ) {
                            Text("Next Step →")
                        }
                    } else {
                        Button(
                            onClick = {
                                prefs.serverUrl = serverUrl
                                prefs.gatewaySecret = secret
                                prefs.sim1Enabled = sim1Enabled
                                prefs.sim2Enabled = sim2Enabled
                                prefs.sim1Balance = sim1BalText.toIntOrNull()?.coerceAtLeast(0) ?: 0
                                prefs.sim2Balance = sim2BalText.toIntOrNull()?.coerceAtLeast(0) ?: 0
                                prefs.setupCompleted = true
                                prefs.serviceRunning = true
                                val svc = Intent(context, GatewayForegroundService::class.java).apply {
                                    action = GatewayForegroundService.ACTION_START
                                }
                                ContextCompat.startForegroundService(context, svc)
                                onCompleted()
                            },
                            colors = ButtonDefaults.buttonColors(containerColor = ForestGreen)
                        ) {
                            Text("Finish & Start Gateway ✓")
                        }
                    }
                }
            }
        }
    ) { innerPadding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(innerPadding)
                .verticalScroll(rememberScrollState())
                .padding(20.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            // Header
            Text(
                text = "LearnVow Gateway Setup",
                fontSize = 24.sp,
                fontWeight = FontWeight.Bold,
                color = DeepNavy
            )
            Text(
                text = "Step $step of 4 — Complete this once on any Android phone (Samsung, Oppo, Xiaomi, etc.) for 24/7 OTP & bKash/Nagad auto-verification.",
                fontSize = 13.sp,
                color = MutedText
            )

            // Progress dots
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                for (i in 1..4) {
                    Box(
                        modifier = Modifier
                            .weight(1f)
                            .height(6.dp)
                            .clip(CircleShape)
                            .background(if (i <= step) ForestGreen else SoftBorder)
                    )
                }
            }

            when (step) {
                1 -> {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = CardSurface),
                        border = BorderStroke(1.dp, SoftBorder),
                        shape = RoundedCornerShape(16.dp)
                    ) {
                        Column(
                            modifier = Modifier.padding(18.dp),
                            verticalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            Text("1. Grant SMS & SIM Permissions", fontWeight = FontWeight.Bold, fontSize = 17.sp, color = DeepNavy)
                            Text(
                                "Required to send OTP SMS from SIM 1/2, read bKash/Nagad payment SMS, and show live status.",
                                fontSize = 13.sp,
                                color = MutedText
                            )

                            permissions.forEach { perm ->
                                val label = when (perm) {
                                    Manifest.permission.SEND_SMS -> "Send SMS (OTP)"
                                    Manifest.permission.RECEIVE_SMS -> "Receive SMS (bKash/Nagad)"
                                    Manifest.permission.READ_SMS -> "Read Inbox (Reboot catch-up)"
                                    Manifest.permission.READ_PHONE_STATE -> "Detect Dual SIM 1 & SIM 2"
                                    Manifest.permission.POST_NOTIFICATIONS -> "Low-Balance & Status Alerts"
                                    else -> perm
                                }
                                val ok = grantedMap[perm] == true
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Text(label, fontSize = 14.sp, color = DeepNavy)
                                    Text(
                                        text = if (ok) "Granted ✓" else "Needed",
                                        fontSize = 12.sp,
                                        fontWeight = FontWeight.SemiBold,
                                        color = if (ok) ForestGreen else WarmAmber
                                    )
                                }
                            }

                            Button(
                                onClick = { permLauncher.launch(permissions.toTypedArray()) },
                                modifier = Modifier.fillMaxWidth(),
                                colors = ButtonDefaults.buttonColors(containerColor = ForestGreen)
                            ) {
                                Text(if (allPermissionsGranted) "All Permissions Granted ✓" else "Grant All Permissions")
                            }

                            OutlinedButton(
                                onClick = {
                                    openAppInfoSettings(context)
                                    refreshTick++
                                },
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Text("Android 13+ Restricted Settings? Open App Info")
                            }
                            Text(
                                "Tip: If SMS permission is greyed out on Android 13+, tap App Info → ⋮ (top right) → Allow restricted settings, then come back and tap Grant.",
                                fontSize = 12.sp,
                                color = MutedText
                            )
                        }
                    }
                }

                2 -> {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = CardSurface),
                        border = BorderStroke(1.dp, SoftBorder),
                        shape = RoundedCornerShape(16.dp)
                    ) {
                        Column(
                            modifier = Modifier.padding(18.dp),
                            verticalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            Text("2. Keep Running 24/7 (Any Android Phone)", fontWeight = FontWeight.Bold, fontSize = 17.sp, color = DeepNavy)
                            Text(
                                "Prevent Samsung/Oppo/Xiaomi/Vivo from sleeping this app in the background and allow auto-restart after reboot.",
                                fontSize = 13.sp,
                                color = MutedText
                            )

                            Surface(
                                color = if (batteryOk) ForestGreenSoft else AmberSoft,
                                shape = RoundedCornerShape(12.dp)
                            ) {
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(12.dp),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Text("Unrestricted Battery", fontWeight = FontWeight.SemiBold, color = DeepNavy)
                                    Text(
                                        if (batteryOk) "Enabled ✓" else "Action Needed",
                                        fontWeight = FontWeight.Bold,
                                        color = if (batteryOk) ForestGreen else WarmAmber
                                    )
                                }
                            }

                            Button(
                                onClick = {
                                    requestIgnoreBatteryOptimizations(context)
                                    refreshTick++
                                },
                                modifier = Modifier.fillMaxWidth(),
                                colors = ButtonDefaults.buttonColors(containerColor = ForestGreen)
                            ) {
                                Text("Allow Unrestricted Battery")
                            }

                            OutlinedButton(
                                onClick = { openDeviceAutoStartSettings(context) },
                                modifier = Modifier.fillMaxWidth()
                            ) {
                                Text("Open Device Battery / Auto-Start Settings")
                            }

                            TextButton(
                                onClick = { refreshTick++ },
                                modifier = Modifier.align(Alignment.End)
                            ) {
                                Text("Refresh Status")
                            }
                        }
                    }
                }

                3 -> {
                    Card(
                        colors = CardDefaults.cardColors(containerColor = CardSurface),
                        border = BorderStroke(1.dp, SoftBorder),
                        shape = RoundedCornerShape(16.dp)
                    ) {
                        Column(
                            modifier = Modifier.padding(18.dp),
                            verticalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            Text("3. Connect to LearnVow Server", fontWeight = FontWeight.Bold, fontSize = 17.sp, color = DeepNavy)
                            Text(
                                "Paste the GATEWAY_DEVICE_SECRET from cPanel .env so this phone can authenticate with HMAC-SHA256.",
                                fontSize = 13.sp,
                                color = MutedText
                            )

                            OutlinedTextField(
                                value = serverUrl,
                                onValueChange = { serverUrl = it },
                                label = { Text("Server URL") },
                                singleLine = true,
                                modifier = Modifier.fillMaxWidth()
                            )

                            OutlinedTextField(
                                value = secret,
                                onValueChange = { secret = it },
                                label = { Text("Gateway Device Secret") },
                                singleLine = true,
                                modifier = Modifier.fillMaxWidth()
                            )

                            Button(
                                onClick = {
                                    prefs.serverUrl = serverUrl
                                    prefs.gatewaySecret = secret
                                    pingTesting = true
                                    pingMessage = ""
                                    scope.launch {
                                        val res = withContext(Dispatchers.IO) {
                                            GatewayApiClient(prefs).ping()
                                        }
                                        pingTesting = false
                                        pingOk = res.ok
                                        pingMessage = res.message
                                    }
                                },
                                enabled = !pingTesting && serverUrl.isNotBlank() && secret.isNotBlank(),
                                modifier = Modifier.fillMaxWidth(),
                                colors = ButtonDefaults.buttonColors(containerColor = DeepNavy)
                            ) {
                                Text(if (pingTesting) "Testing Connection..." else "Test Connection")
                            }

                            if (pingMessage.isNotBlank()) {
                                Surface(
                                    color = if (pingOk) ForestGreenSoft else DangerSoft,
                                    shape = RoundedCornerShape(10.dp)
                                ) {
                                    Text(
                                        text = pingMessage,
                                        modifier = Modifier.padding(12.dp),
                                        fontSize = 13.sp,
                                        fontWeight = FontWeight.Medium,
                                        color = if (pingOk) ForestGreen else DangerRed
                                    )
                                }
                            }
                        }
                    }
                }

                4 -> {
                    val activeSims = remember(refreshTick) { SimManagerHelper(context, prefs).detectActiveSims() }
                    val sim1Carrier = activeSims.firstOrNull { it.slotNumber == 1 }?.carrierName ?: "SIM 1"
                    val sim2Carrier = activeSims.firstOrNull { it.slotNumber == 2 }?.carrierName ?: "SIM 2 (Not detected)"

                    Card(
                        colors = CardDefaults.cardColors(containerColor = CardSurface),
                        border = BorderStroke(1.dp, SoftBorder),
                        shape = RoundedCornerShape(16.dp)
                    ) {
                        Column(
                            modifier = Modifier.padding(18.dp),
                            verticalArrangement = Arrangement.spacedBy(14.dp)
                        ) {
                            Text("4. SIMs & Starting SMS Balance", fontWeight = FontWeight.Bold, fontSize = 17.sp, color = DeepNavy)
                            Text(
                                "Enable the SIMs that have an active SMS bundle and enter how many SMS you bought so the app tracks remaining balance.",
                                fontSize = 13.sp,
                                color = MutedText
                            )

                            // SIM 1
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column {
                                    Text("SIM 1 ($sim1Carrier)", fontWeight = FontWeight.SemiBold, color = DeepNavy)
                                    Text("Use for OTP sending", fontSize = 12.sp, color = MutedText)
                                }
                                Switch(checked = sim1Enabled, onCheckedChange = { sim1Enabled = it })
                            }
                            OutlinedTextField(
                                value = sim1BalText,
                                onValueChange = { sim1BalText = it.filter(Char::isDigit) },
                                label = { Text("SIM 1 Starting SMS Balance (e.g. 500)") },
                                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                singleLine = true,
                                modifier = Modifier.fillMaxWidth()
                            )

                            HorizontalDivider(color = SoftBorder)

                            // SIM 2
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column {
                                    Text("SIM 2 ($sim2Carrier)", fontWeight = FontWeight.SemiBold, color = DeepNavy)
                                    Text("Optional second SIM for Round-Robin", fontSize = 12.sp, color = MutedText)
                                }
                                Switch(checked = sim2Enabled, onCheckedChange = { sim2Enabled = it })
                            }
                            OutlinedTextField(
                                value = sim2BalText,
                                onValueChange = { sim2BalText = it.filter(Char::isDigit) },
                                label = { Text("SIM 2 Starting SMS Balance") },
                                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                singleLine = true,
                                modifier = Modifier.fillMaxWidth()
                            )
                        }
                    }
                }
            }
        }
    }
}
