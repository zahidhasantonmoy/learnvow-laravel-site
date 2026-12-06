package com.learnvow.gateway.parser

import kotlin.math.roundToLong

data class ParsedMfsSms(
    val provider: String, // "bkash" or "nagad"
    val senderAddress: String,
    val trxId: String,
    val amountPoisha: Long,
    val senderNumber: String?,
    val rawBody: String,
)

/**
 * Parses official Bangladeshi bKash and Nagad confirmation SMS messages.
 * Strictly ignores untrusted sender addresses to prevent spoofed SMS attacks.
 */
object MfsSmsParser {
    private val ALLOWED_BKASH_SENDERS = setOf("bkash")
    private val ALLOWED_NAGAD_SENDERS = setOf("nagad")

    private val AMOUNT_REGEX = Regex("""(?:Tk|BDT|৳)\s*([0-9][0-9,]*(?:\.[0-9]{1,2})?)""", RegexOption.IGNORE_CASE)
    private val TRX_REGEX = Regex("""(?:TrxID|TxnID|Trans\s*ID)\s*[:\-]?\s*([A-Z0-9]{6,24})""", RegexOption.IGNORE_CASE)
    private val SENDER_REGEX = Regex("""(?:from|Sender|A/C)\s*[:\-]?\s*(01[3-9]\d{8})""", RegexOption.IGNORE_CASE)
    private val RECEIVED_HINTS = listOf("received", "cash in", "money received", "payment of", "পেয়েছেন")

    fun isOfficialSender(senderAddress: String): Boolean {
        val clean = senderAddress.trim().lowercase()
        return clean in ALLOWED_BKASH_SENDERS || clean in ALLOWED_NAGAD_SENDERS
    }

    fun parse(senderAddress: String, body: String): ParsedMfsSms? {
        val cleanSender = senderAddress.trim()
        val lowerSender = cleanSender.lowercase()

        val provider = when {
            lowerSender in ALLOWED_BKASH_SENDERS -> "bkash"
            lowerSender in ALLOWED_NAGAD_SENDERS -> "nagad"
            else -> return null
        }

        val lowerBody = body.lowercase()
        if (RECEIVED_HINTS.none { lowerBody.contains(it) }) {
            return null
        }

        val amountMatch = AMOUNT_REGEX.find(body) ?: return null
        val trxMatch = TRX_REGEX.find(body) ?: return null

        val amountStr = amountMatch.groupValues[1].replace(",", "")
        val amountBdt = amountStr.toDoubleOrNull() ?: return null
        val amountPoisha = (amountBdt * 100.0).roundToLong()
        if (amountPoisha <= 0L) return null

        val trxId = trxMatch.groupValues[1].trim().uppercase()
        val senderNum = SENDER_REGEX.find(body)?.groupValues?.get(1)

        return ParsedMfsSms(
            provider = provider,
            senderAddress = cleanSender,
            trxId = trxId,
            amountPoisha = amountPoisha,
            senderNumber = senderNum,
            rawBody = body.trim(),
        )
    }
}
