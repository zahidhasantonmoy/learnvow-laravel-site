package com.learnvow.gateway.crypto

import javax.crypto.Mac
import javax.crypto.spec.SecretKeySpec

/**
 * Generates HMAC-SHA256 signatures matching Laravel's VerifyGatewaySignature middleware:
 *   signature = lowercase_hex(hmac_sha256(timestamp + "." + rawBody, secret))
 */
object HmacSigner {
    fun sign(timestampSeconds: Long, rawBody: String, secret: String): String {
        val payload = "$timestampSeconds.$rawBody"
        val mac = Mac.getInstance("HmacSHA256")
        mac.init(SecretKeySpec(secret.toByteArray(Charsets.UTF_8), "HmacSHA256"))
        val bytes = mac.doFinal(payload.toByteArray(Charsets.UTF_8))
        return bytes.joinToString("") { "%02x".format(it) }
    }
}
