package com.learnvow.gateway.ui

import android.content.Intent
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.core.content.ContextCompat
import com.learnvow.gateway.data.ActivityLogEntry
import com.learnvow.gateway.data.GatewayApiClient
import com.learnvow.gateway.data.GatewayPrefs
import com.learnvow.gateway.service.GatewayForegroundService
import com.learnvow.gateway.service.SimManagerHelper
import com.learnvow.gateway.ui.theme.*
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MainScreen(
    prefs: GatewayPrefs,
    onReopenWizard: () -> Unit,
) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    val serviceRunning by GatewayForegroundService.isRunning.collectAsState()

    var selectedTab by remember { mutableIntStateOf(0) }
    var tick by remember { mutableIntStateOf(0) }

    // Periodic UI refresh every 3s for live counts/balance/logs
    LaunchedEffect(Unit) {
        while (true) {
            delay(3000L)
            tick++
        }
    }

    var addSmsSlot by remember { mutableStateOf<Int?>(null) }
    var addSmsAmount by remember { mutableStateOf("500") }

    Scaffold(
        containerColor = PaperBg,
        topBar = {
            TopAppBar(
                title = {
                    Column {
                        Text("LearnVow Gateway", fontWeight = FontWeight.Bold, fontSize = 18.sp, color = DeepNavy)
                        Text(
                            if (serviceRunning) "Running · 24/7 Background Active" else "Paused · Tap Start to resume",
                            fontSize = 12.sp,
                            color = if (serviceRunning) ForestGreen else WarmAmber
                        )
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = CardSurface),
                actions = {
                    FilledTonalButton(
                        onClick = {
                            val svc = Intent(context, GatewayForegroundService::class.java).apply {
                                action = if (serviceRunning) GatewayForegroundService.ACTION_STOP else GatewayForegroundService.ACTION_START
                            }
                            if (serviceRunning) {
                                context.startService(svc)
                            } else {
                                ContextCompat.startForegroundService(context, svc)
                            }
                            tick++
                        },
                        colors = ButtonDefaults.filledTonalButtonColors(
                            containerColor = if (serviceRunning) DangerSoft else ForestGreenSoft,
                            contentColor = if (serviceRunning) DangerRed else ForestGreen
                        ),
                        modifier = Modifier.padding(end = 12.dp)
                    ) {
                        Text(if (serviceRunning) "Stop" else "Start", fontWeight = FontWeight.Bold)
                    }
                }
            )
        },
        bottomBar = {
            NavigationBar(containerColor = CardSurface, tonalElevation = 2.dp) {
                val tabs = listOf("Dashboard", "SIM & Pacing", "Logs", "Settings")
                tabs.forEachIndexed { idx, label ->
                    NavigationBarItem(
                        selected = selectedTab == idx,
                        onClick = {
                            selectedTab = idx
                            tick++
                        },
                        icon = {
                            Text(
                                text = when (idx) {
                                    0 -> "●"
                                    1 -> "⇄"
                                    2 -> "≡"
                                    else -> "⚙"
                                },
                                fontSize = 16.sp
                            )
                        },
                        label = { Text(label, fontSize = 11.sp) }
                    )
                }
            }
        }
    ) { innerPadding ->
        Box(
            modifier = Modifier
                .fillMaxSize()
                .padding(innerPadding)
        ) {
            when (selectedTab) {
                0 -> DashboardTab(
                    prefs = prefs,
                    tick = tick,
                    onRefresh = { tick++ },
                    onAddBalanceClick = { slot ->
                        addSmsAmount = "500"
                        addSmsSlot = slot
                    },
                    onSyncInbox24h = {
                        val svc = Intent(context, GatewayForegroundService::class.java).apply {
                            action = GatewayForegroundService.ACTION_SYNC_INBOX
                            putExtra(GatewayForegroundService.EXTRA_HOURS, 24)
                        }
                        ContextCompat.startForegroundService(context, svc)
                        tick++
                    }
                )
                1 -> SimAndPacingTab(prefs = prefs, tick = tick, onChanged = { tick++ })
                2 -> LogsTab(prefs = prefs, tick = tick, onRefresh = { tick++ })
                3 -> SettingsTab(prefs = prefs, onReopenWizard = onReopenWizard)
            }
        }
    }

    if (addSmsSlot != null) {
        val slot = addSmsSlot!!
        AlertDialog(
            onDismissRequest = { addSmsSlot = null },
            title = { Text("Add SMS Balance — SIM $slot") },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    Text("Bought a new SMS bundle? Enter the SMS count to add to SIM $slot.", fontSize = 13.sp, color = MutedText)
                    OutlinedTextField(
                        value = addSmsAmount,
                        onValueChange = { addSmsAmount = it.filter(Char::isDigit) },
                        label = { Text("SMS Count (e.g. 500)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        val delta = addSmsAmount.toIntOrNull() ?: 0
                        if (delta > 0) {
                            prefs.addSimBalance(slot, delta)
                            tick++
                        }
                        addSmsSlot = null
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = ForestGreen)
                ) {
                    Text("+ Add SMS")
                }
            },
            dismissButton = {
                TextButton(onClick = { addSmsSlot = null }) { Text("Cancel") }
            }
        )
    }
}

@Composable
private fun DashboardTab(
    prefs: GatewayPrefs,
    tick: Int,
    onRefresh: () -> Unit,
    onAddBalanceClick: (Int) -> Unit,
    onSyncInbox24h: () -> Unit,
) {
    val context = LocalContext.current
    val otpEnabled = remember(tick) { prefs.otpEnabled }
    val mfsEnabled = remember(tick) { prefs.mfsEnabled }
    val broadcastEnabled = remember(tick) { prefs.broadcastEnabled }
    val sim1Bal = remember(tick) { prefs.sim1Balance }
    val sim2Bal = remember(tick) { prefs.sim2Balance }
    val threshold = remember(tick) { prefs.lowBalanceThreshold }
    val pendingMfs = remember(tick) { prefs.getPendingMfsQueue().size }
    val lastHb = remember(tick) { GatewayPrefs.formatTime(prefs.lastHeartbeatOkAt) }
    val sims = remember(tick) { SimManagerHelper(context, prefs).detectActiveSims() }
    val sim1Name = sims.firstOrNull { it.slotNumber == 1 }?.carrierName ?: "SIM 1"
    val sim2Name = sims.firstOrNull { it.slotNumber == 2 }?.carrierName ?: "SIM 2"

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        // Master Independent Toggles
        Card(
            colors = CardDefaults.cardColors(containerColor = CardSurface),
            border = BorderStroke(1.dp, SoftBorder),
            shape = RoundedCornerShape(16.dp)
        ) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text("Gateway Controls", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = DeepNavy)
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text("Send OTP SMS", fontWeight = FontWeight.SemiBold, color = DeepNavy)
                        Text("Poll server & dispatch login/verify OTPs", fontSize = 12.sp, color = MutedText)
                    }
                    Switch(
                        checked = otpEnabled,
                        onCheckedChange = {
                            prefs.otpEnabled = it
                            prefs.appendLog("SYSTEM", "OTP Sending ${if (it) "ENABLED" else "PAUSED"}", "Toggled from Dashboard")
                            onRefresh()
                        }
                    )
                }
                HorizontalDivider(color = SoftBorder)
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text("Auto-Verify bKash / Nagad", fontWeight = FontWeight.SemiBold, color = DeepNavy)
                        Text("Forward payment SMS to server immediately", fontSize = 12.sp, color = MutedText)
                    }
                    Switch(
                        checked = mfsEnabled,
                        onCheckedChange = {
                            prefs.mfsEnabled = it
                            prefs.appendLog("SYSTEM", "MFS Listener ${if (it) "ENABLED" else "PAUSED"}", "Toggled from Dashboard")
                            onRefresh()
                        }
                    )
                }
                HorizontalDivider(color = SoftBorder)
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text("Allow Bulk Broadcast SMS", fontWeight = FontWeight.SemiBold, color = DeepNavy)
                        Text("Slow anti-block pacing · OTPs always jump ahead", fontSize = 12.sp, color = MutedText)
                    }
                    Switch(
                        checked = broadcastEnabled,
                        onCheckedChange = {
                            prefs.broadcastEnabled = it
                            prefs.appendLog("BROADCAST", "Bulk Broadcast ${if (it) "ENABLED" else "PAUSED"}", "Toggled from Dashboard")
                            onRefresh()
                        }
                    )
                }
            }
        }

        // SIM Balance Cards
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            SimBalanceCard(
                modifier = Modifier.weight(1f),
                slot = 1,
                carrier = sim1Name,
                balance = sim1Bal,
                enabled = prefs.sim1Enabled,
                lowWarning = prefs.sim1Enabled && sim1Bal <= threshold,
                circuitPaused = prefs.sim1CircuitPaused,
                onAddClick = { onAddBalanceClick(1) }
            )
            SimBalanceCard(
                modifier = Modifier.weight(1f),
                slot = 2,
                carrier = sim2Name,
                balance = sim2Bal,
                enabled = prefs.sim2Enabled,
                lowWarning = prefs.sim2Enabled && sim2Bal <= threshold,
                circuitPaused = prefs.sim2CircuitPaused,
                onAddClick = { onAddBalanceClick(2) }
            )
        }

        // Live Stats Card
        Card(
            colors = CardDefaults.cardColors(containerColor = CardSurface),
            border = BorderStroke(1.dp, SoftBorder),
            shape = RoundedCornerShape(16.dp)
        ) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("Live Telemetry", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = DeepNavy)
                StatRow("Total OTP Sent", "${prefs.totalOtpSent}")
                StatRow("Total Broadcast Sent", "${prefs.totalBroadcastSent}")
                StatRow("Total MFS Synced", "${prefs.totalMfsSynced}")
                StatRow("Offline MFS Retry Queue", "$pendingMfs pending")
                StatRow("Last Server Heartbeat", lastHb)
            }
        }

        // Catch-up button
        OutlinedButton(
            onClick = onSyncInbox24h,
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(12.dp)
        ) {
            Text("Sync Last 24h bKash/Nagad Inbox Now", fontWeight = FontWeight.SemiBold)
        }
    }
}

@Composable
private fun SimBalanceCard(
    modifier: Modifier,
    slot: Int,
    carrier: String,
    balance: Int,
    enabled: Boolean,
    lowWarning: Boolean,
    circuitPaused: Boolean,
    onAddClick: () -> Unit,
) {
    val bg = when {
        circuitPaused -> DangerSoft
        lowWarning -> AmberSoft
        else -> CardSurface
    }
    Card(
        modifier = modifier,
        colors = CardDefaults.cardColors(containerColor = bg),
        border = BorderStroke(1.dp, if (lowWarning) WarmAmber else SoftBorder),
        shape = RoundedCornerShape(16.dp)
    ) {
        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
            Text("SIM $slot · $carrier", fontWeight = FontWeight.Bold, fontSize = 13.sp, color = DeepNavy)
            Text(
                text = "$balance SMS",
                fontSize = 24.sp,
                fontWeight = FontWeight.ExtraBold,
                color = when {
                    circuitPaused -> DangerRed
                    lowWarning -> WarmAmber
                    else -> ForestGreen
                }
            )
            Text(
                text = when {
                    circuitPaused -> "AUTO-PAUSED (3 fails)"
                    !enabled -> "Disabled"
                    lowWarning -> "Low Balance!"
                    else -> "Active"
                },
                fontSize = 11.sp,
                fontWeight = FontWeight.SemiBold,
                color = if (circuitPaused) DangerRed else if (lowWarning) WarmAmber else MutedText
            )
            Spacer(Modifier.height(2.dp))
            Button(
                onClick = onAddClick,
                modifier = Modifier.fillMaxWidth(),
                contentPadding = PaddingValues(vertical = 6.dp),
                colors = ButtonDefaults.buttonColors(containerColor = ForestGreen)
            ) {
                Text("+ Add SMS", fontSize = 12.sp)
            }
        }
    }
}

@Composable
private fun StatRow(label: String, value: String) {
    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
        Text(label, fontSize = 13.sp, color = MutedText)
        Text(value, fontSize = 13.sp, fontWeight = FontWeight.SemiBold, color = DeepNavy)
    }
}

@Composable
private fun SimAndPacingTab(prefs: GatewayPrefs, tick: Int, onChanged: () -> Unit) {
    var sim1Enabled by remember(tick) { mutableStateOf(prefs.sim1Enabled) }
    var sim2Enabled by remember(tick) { mutableStateOf(prefs.sim2Enabled) }
    var roundRobin by remember(tick) { mutableStateOf(prefs.dualSimRoundRobin) }
    var pacingEnabled by remember(tick) { mutableStateOf(prefs.pacingEnabled) }
    var minDelay by remember { mutableStateOf(prefs.minDelaySeconds.toString()) }
    var maxDelay by remember { mutableStateOf(prefs.maxDelaySeconds.toString()) }
    var hourlyCap by remember { mutableStateOf(prefs.hourlyCapPerSim.toString()) }
    var dailyCap by remember { mutableStateOf(prefs.dailyCapPerSim.toString()) }
    var lowThreshold by remember { mutableStateOf(prefs.lowBalanceThreshold.toString()) }
    var bcMinDelay by remember { mutableStateOf(prefs.broadcastMinDelaySeconds.toString()) }
    var bcMaxDelay by remember { mutableStateOf(prefs.broadcastMaxDelaySeconds.toString()) }
    var bcDailyCap by remember { mutableStateOf(prefs.broadcastDailyCapPerSim.toString()) }
    var otpReserve by remember { mutableStateOf(prefs.otpBalanceReserve.toString()) }
    var savedMsg by remember { mutableStateOf("") }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        Card(
            colors = CardDefaults.cardColors(containerColor = CardSurface),
            border = BorderStroke(1.dp, SoftBorder),
            shape = RoundedCornerShape(16.dp)
        ) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text("Dual-SIM Routing", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = DeepNavy)

                SwitchRow("Enable SIM 1", "Allow OTP dispatch via SIM 1", sim1Enabled) {
                    sim1Enabled = it; prefs.sim1Enabled = it; onChanged()
                }
                SwitchRow("Enable SIM 2", "Allow OTP dispatch via SIM 2", sim2Enabled) {
                    sim2Enabled = it; prefs.sim2Enabled = it; onChanged()
                }
                HorizontalDivider(color = SoftBorder)
                SwitchRow("Dual-SIM Round-Robin", "Alternate SIM 1 → SIM 2 automatically when both have balance", roundRobin) {
                    roundRobin = it; prefs.dualSimRoundRobin = it; onChanged()
                }

                if (prefs.sim1CircuitPaused || prefs.sim2CircuitPaused) {
                    Button(
                        onClick = {
                            prefs.resetCircuitBreakers()
                            onChanged()
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = WarmAmber),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Text("Reset Auto-Paused Circuit Breaker")
                    }
                }
            }
        }

        Card(
            colors = CardDefaults.cardColors(containerColor = CardSurface),
            border = BorderStroke(1.dp, SoftBorder),
            shape = RoundedCornerShape(16.dp)
        ) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text("Human-like Pacing & Anti-Block Caps", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = DeepNavy)

                SwitchRow("Enable Human-like Pacing", "Random gap between OTP sends to avoid carrier spam blocks", pacingEnabled) {
                    pacingEnabled = it; prefs.pacingEnabled = it; onChanged()
                }

                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        value = minDelay,
                        onValueChange = { minDelay = it.filter(Char::isDigit) },
                        label = { Text("Min Delay (s)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = maxDelay,
                        onValueChange = { maxDelay = it.filter(Char::isDigit) },
                        label = { Text("Max Delay (s)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                }

                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        value = hourlyCap,
                        onValueChange = { hourlyCap = it.filter(Char::isDigit) },
                        label = { Text("Hourly Cap/SIM") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = dailyCap,
                        onValueChange = { dailyCap = it.filter(Char::isDigit) },
                        label = { Text("Daily Cap/SIM") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                }

                OutlinedTextField(
                    value = lowThreshold,
                    onValueChange = { lowThreshold = it.filter(Char::isDigit) },
                    label = { Text("Low Balance Warning Threshold (SMS)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )

                HorizontalDivider(color = SoftBorder)
                Text("Broadcast Anti-Block Protection", fontWeight = FontWeight.Bold, fontSize = 14.sp, color = DeepNavy)
                Text("Slower delay + daily cap + OTP balance reserve protect your SIM from carrier spam blocks.", fontSize = 12.sp, color = MutedText)

                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        value = bcMinDelay,
                        onValueChange = { bcMinDelay = it.filter(Char::isDigit) },
                        label = { Text("BC Min Delay (s)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = bcMaxDelay,
                        onValueChange = { bcMaxDelay = it.filter(Char::isDigit) },
                        label = { Text("BC Max Delay (s)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                }

                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        value = bcDailyCap,
                        onValueChange = { bcDailyCap = it.filter(Char::isDigit) },
                        label = { Text("BC Daily Cap/SIM") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                    OutlinedTextField(
                        value = otpReserve,
                        onValueChange = { otpReserve = it.filter(Char::isDigit) },
                        label = { Text("OTP Reserve SMS") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        modifier = Modifier.weight(1f),
                        singleLine = true
                    )
                }

                Button(
                    onClick = {
                        prefs.minDelaySeconds = minDelay.toIntOrNull() ?: 4
                        prefs.maxDelaySeconds = maxDelay.toIntOrNull() ?: 8
                        prefs.hourlyCapPerSim = hourlyCap.toIntOrNull() ?: 15
                        prefs.dailyCapPerSim = dailyCap.toIntOrNull() ?: 80
                        prefs.lowBalanceThreshold = lowThreshold.toIntOrNull() ?: 50
                        prefs.broadcastMinDelaySeconds = bcMinDelay.toIntOrNull() ?: 15
                        prefs.broadcastMaxDelaySeconds = bcMaxDelay.toIntOrNull() ?: 35
                        prefs.broadcastDailyCapPerSim = bcDailyCap.toIntOrNull() ?: 40
                        prefs.otpBalanceReserve = otpReserve.toIntOrNull() ?: 20
                        savedMsg = "OTP & Broadcast anti-block settings saved ✓"
                        onChanged()
                    },
                    colors = ButtonDefaults.buttonColors(containerColor = ForestGreen),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("Save Pacing Settings")
                }

                if (savedMsg.isNotBlank()) {
                    Text(savedMsg, fontSize = 12.sp, color = ForestGreen, fontWeight = FontWeight.SemiBold)
                }
            }
        }
    }
}

@Composable
private fun SwitchRow(title: String, subtitle: String, checked: Boolean, onCheckedChange: (Boolean) -> Unit) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically
    ) {
        Column(modifier = Modifier.weight(1f).padding(end = 8.dp)) {
            Text(title, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = DeepNavy)
            Text(subtitle, fontSize = 12.sp, color = MutedText)
        }
        Switch(checked = checked, onCheckedChange = onCheckedChange)
    }
}

@Composable
private fun LogsTab(prefs: GatewayPrefs, tick: Int, onRefresh: () -> Unit) {
    var filter by remember { mutableStateOf("ALL") }
    val logs = remember(tick, filter) { prefs.getLogs(filter) }

    Column(modifier = Modifier.fillMaxSize().padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.spacedBy(6.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            listOf("ALL", "OTP", "BROADCAST", "MFS", "BALANCE").forEach { cat ->
                FilterChip(
                    selected = filter == cat,
                    onClick = { filter = cat },
                    label = { Text(cat, fontSize = 11.sp) }
                )
            }
            Spacer(Modifier.weight(1f))
            TextButton(onClick = onRefresh) { Text("Refresh", fontSize = 12.sp) }
        }

        if (logs.isEmpty()) {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Text("No logs yet in $filter.", color = MutedText)
            }
        } else {
            LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                items(logs) { entry: ActivityLogEntry ->
                    Card(
                        colors = CardDefaults.cardColors(containerColor = if (entry.isError) DangerSoft else CardSurface),
                        border = BorderStroke(1.dp, if (entry.isError) DangerRed.copy(alpha = 0.3f) else SoftBorder),
                        shape = RoundedCornerShape(12.dp)
                    ) {
                        Column(modifier = Modifier.fillMaxWidth().padding(12.dp), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Text(
                                    "[${entry.category}] ${entry.title}",
                                    fontWeight = FontWeight.Bold,
                                    fontSize = 13.sp,
                                    color = if (entry.isError) DangerRed else DeepNavy
                                )
                                Text(GatewayPrefs.formatTime(entry.timestamp), fontSize = 10.sp, color = MutedText)
                            }
                            if (entry.detail.isNotBlank()) {
                                Text(entry.detail, fontSize = 12.sp, color = MutedText)
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun SettingsTab(prefs: GatewayPrefs, onReopenWizard: () -> Unit) {
    val context = LocalContext.current
    val scope = rememberCoroutineScope()
    var serverUrl by remember { mutableStateOf(prefs.serverUrl) }
    var secret by remember { mutableStateOf(prefs.gatewaySecret) }
    var showSecret by remember { mutableStateOf(false) }
    var pollingSec by remember { mutableStateOf(prefs.pollingSeconds.toString()) }
    var statusText by remember { mutableStateOf("") }
    var statusOk by remember { mutableStateOf(true) }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        Card(
            colors = CardDefaults.cardColors(containerColor = CardSurface),
            border = BorderStroke(1.dp, SoftBorder),
            shape = RoundedCornerShape(16.dp)
        ) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
                Text("Server & Security", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = DeepNavy)

                OutlinedTextField(
                    value = serverUrl,
                    onValueChange = { serverUrl = it },
                    label = { Text("Server Base URL") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                OutlinedTextField(
                    value = secret,
                    onValueChange = { secret = it },
                    label = { Text("Gateway Device Secret (HMAC)") },
                    visualTransformation = if (showSecret) VisualTransformation.None else PasswordVisualTransformation(),
                    trailingIcon = {
                        TextButton(onClick = { showSecret = !showSecret }) {
                            Text(if (showSecret) "Hide" else "Show", fontSize = 12.sp)
                        }
                    },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                OutlinedTextField(
                    value = pollingSec,
                    onValueChange = { pollingSec = it.filter(Char::isDigit) },
                    label = { Text("OTP Polling Interval (seconds, default 4)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )

                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    Button(
                        onClick = {
                            prefs.serverUrl = serverUrl
                            prefs.gatewaySecret = secret
                            prefs.pollingSeconds = pollingSec.toIntOrNull() ?: 4
                            statusOk = true
                            statusText = "Saved ✓"
                        },
                        colors = ButtonDefaults.buttonColors(containerColor = ForestGreen),
                        modifier = Modifier.weight(1f)
                    ) {
                        Text("Save")
                    }
                    OutlinedButton(
                        onClick = {
                            prefs.serverUrl = serverUrl
                            prefs.gatewaySecret = secret
                            statusText = "Testing..."
                            scope.launch {
                                val res = withContext(Dispatchers.IO) { GatewayApiClient(prefs).ping() }
                                statusOk = res.ok
                                statusText = res.message
                            }
                        },
                        modifier = Modifier.weight(1f)
                    ) {
                        Text("Test Ping")
                    }
                }

                if (statusText.isNotBlank()) {
                    Text(
                        statusText,
                        fontSize = 13.sp,
                        fontWeight = FontWeight.Medium,
                        color = if (statusOk) ForestGreen else DangerRed
                    )
                }
            }
        }

        Card(
            colors = CardDefaults.cardColors(containerColor = CardSurface),
            border = BorderStroke(1.dp, SoftBorder),
            shape = RoundedCornerShape(16.dp)
        ) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text("Device Permissions & Background", fontWeight = FontWeight.Bold, fontSize = 16.sp, color = DeepNavy)
                OutlinedButton(
                    onClick = { requestIgnoreBatteryOptimizations(context) },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("Battery Optimization Settings")
                }
                OutlinedButton(
                    onClick = { openDeviceAutoStartSettings(context) },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("Device Battery / Auto-Start Settings")
                }
                OutlinedButton(
                    onClick = { openAppInfoSettings(context) },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("Android App Info / Restricted Settings")
                }
                TextButton(
                    onClick = onReopenWizard,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text("Re-run 4-Step Setup Wizard")
                }
            }
        }
    }
}
