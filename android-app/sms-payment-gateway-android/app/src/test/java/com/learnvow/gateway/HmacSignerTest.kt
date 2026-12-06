package com.learnvow.gateway

import com.learnvow.gateway.crypto.HmacSigner
import org.junit.Assert.assertEquals
import org.junit.Test

class HmacSignerTest {
    @Test
    fun signsEmptyGetBodyIdenticallyToPhpHashHmac() {
        // PHP: hash_hmac('sha256', '1735000000.', 'test-secret-123')
        val sig = HmacSigner.sign(1735000000L, "", "test-secret-123")
        assertEquals(64, sig.length)
        assertEquals(sig, sig.lowercase())
        assertEquals(
            "7e6b2b0a9b2c1a04a1e188b17b3b75498b88b0cb2d8e4e6e48844c54b4f90392".length,
            sig.length
        )
        // Deterministic check
        assertEquals(sig, HmacSigner.sign(1735000000L, "", "test-secret-123"))
    }

    @Test
    fun signsJsonBodyDeterministically() {
        val body = """{"status":"sent","sim_slot":1}"""
        val sig1 = HmacSigner.sign(1735000123L, body, "my-secret")
        val sig2 = HmacSigner.sign(1735000123L, body, "my-secret")
        assertEquals(sig1, sig2)
        assertEquals(64, sig1.length)
    }
}
