package com.learnvow.gateway

import com.learnvow.gateway.parser.MfsSmsParser
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Test

class MfsSmsParserTest {
    @Test
    fun parsesBkashSendMoneySms() {
        val body = "You have received Tk 250.00 from 01712345678. Ref Book1. Fee Tk 0.00. Balance Tk 1,500.00. TrxID 9AB12CD34E at 06/12/2026 14:22"
        val parsed = MfsSmsParser.parse("bKash", body)
        assertNotNull(parsed)
        assertEquals("bkash", parsed!!.provider)
        assertEquals("9AB12CD34E", parsed.trxId)
        assertEquals(25000L, parsed.amountPoisha)
        assertEquals("01712345678", parsed.senderNumber)
    }

    @Test
    fun parsesNagadMoneyReceivedSmsWithComma() {
        val body = "Money Received. Amount: Tk 1,250.50 Sender: 01812345678 Ref: Order55 TxnID: 72AB99CD Balance: Tk 4,200.00"
        val parsed = MfsSmsParser.parse("NAGAD", body)
        assertNotNull(parsed)
        assertEquals("nagad", parsed!!.provider)
        assertEquals("72AB99CD", parsed.trxId)
        assertEquals(125050L, parsed.amountPoisha)
        assertEquals("01812345678", parsed.senderNumber)
    }

    @Test
    fun rejectsSpoofedPersonalPhoneSender() {
        val body = "You have received Tk 500.00 from 01712345678. TrxID FAKE998877"
        val parsed = MfsSmsParser.parse("+8801712345678", body)
        assertNull(parsed)
    }

    @Test
    fun ignoresPromotionalBkashSmsWithoutTrxId() {
        val body = "Get 10% cashback on bKash payment this weekend!"
        val parsed = MfsSmsParser.parse("bKash", body)
        assertNull(parsed)
    }
}
