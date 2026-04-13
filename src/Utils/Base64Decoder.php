<?php

namespace Sublink\Utils;

use InvalidArgumentException;

/**
 * Base64 Decoder Utility
 *
 * Handles standard and URL-safe Base64 encoding/decoding
 */
class Base64Decoder {
    /**
     * Decode Base64 string (supports both standard and URL-safe variants)
     *
     * @param string $data Base64 encoded data
     * @return string Decoded string
     * @throws InvalidArgumentException
     */
    public static function decode(string $data): string {
        // Remove any whitespace
        $data = trim($data);

        if (empty($data)) {
            throw new InvalidArgumentException("Empty data provided");
        }

        // Try standard Base64 first
        $decoded = base64_decode($data, true);
        if ($decoded !== false) {
            return $decoded;
        }

        // Try URL-safe Base64 (replace - with + and _ with /)
        $urlSafeData = strtr($data, '-_', '+/');

        // Add padding if needed
        $padding = strlen($urlSafeData) % 4;
        if ($padding !== 0) {
            $urlSafeData .= str_repeat('=', 4 - $padding);
        }

        $decoded = base64_decode($urlSafeData, true);
        if ($decoded !== false) {
            return $decoded;
        }

        // Last resort: try without strict mode
        $decoded = base64_decode($data, false);
        if ($decoded !== false) {
            return $decoded;
        }

        throw new InvalidArgumentException("Failed to decode Base64 data");
    }

    /**
     * Encode string to Base64
     *
     * @param string $data Data to encode
     * @param bool $urlSafe Use URL-safe encoding
     * @return string Base64 encoded string
     */
    public static function encode(string $data, bool $urlSafe = false): string {
        $encoded = base64_encode($data);

        if ($urlSafe) {
            // Replace + with - and / with _
            $encoded = strtr($encoded, '+/', '-_');
            // Remove padding
            $encoded = rtrim($encoded, '=');
        }

        return $encoded;
    }

    /**
     * Check if string is valid Base64
     *
     * @param string $data Data to check
     * @return bool
     */
    public static function isValid(string $data): bool {
        try {
            self::decode($data);
            return true;
        } catch (InvalidArgumentException $e) {
            return false;
        }
    }
}
