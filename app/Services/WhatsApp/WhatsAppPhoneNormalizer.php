<?php

namespace App\Services\WhatsApp;

/**
 * Normalizes and validates E.164 international phone numbers for wa.me URLs (SRS FR-018).
 */
final class WhatsAppPhoneNormalizer
{
    public function normalize(?string $rawPhone): ?string
    {
        if ($rawPhone === null) {
            return null;
        }

        $trimmed = trim($rawPhone);
        if ($trimmed === '') {
            return null;
        }

        // Allow optional leading '+' followed by digits/spaces/hyphens, then strip separators.
        if (preg_match('/^\+?[0-9\s\-().]+$/', $trimmed) !== 1) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        // E.164 without leading '+': must not start with '0', must be 8..15 digits.
        if ($digits === '' || str_starts_with($digits, '0')) {
            return null;
        }

        $length = strlen($digits);
        if ($length < 8 || $length > 15) {
            return null;
        }

        return $digits;
    }
}
