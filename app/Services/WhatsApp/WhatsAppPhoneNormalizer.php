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

    /**
     * Normalize Indonesian WhatsApp business number input into canonical `628...` digits.
     *
     * Accepted inputs:
     * - `81234567890` -> `6281234567890`
     * - `081234567890` -> `6281234567890`
     * - `6281234567890` -> `6281234567890`
     * - `+6281234567890` -> `6281234567890`
     *
     * Policy: Indonesian mobile numbers (9-13 national digits starting with `8[1-9]`,
     * yielding 11-15 canonical E.164 digits starting with `628`).
     */
    public function normalizeIndonesian(?string $rawPhone): ?string
    {
        if ($rawPhone === null) {
            return null;
        }

        $trimmed = trim($rawPhone);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^\+?[0-9\s\-().]+$/', $trimmed) !== 1) {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        if ($hasPlus) {
            if (! str_starts_with($digits, '62')) {
                return null;
            }
            $canonical = $digits;
        } elseif (str_starts_with($digits, '62')) {
            $canonical = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $canonical = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $canonical = '62' . $digits;
        } else {
            return null;
        }

        if (preg_match('/^628[1-9][0-9]{7,11}$/', $canonical) !== 1) {
            return null;
        }

        return $canonical;
    }

    public function toNationalInput(?string $canonical): string
    {
        if ($canonical === null || $canonical === '') {
            return '';
        }

        $normalized = $this->normalizeIndonesian($canonical);
        if ($normalized === null) {
            return '';
        }

        return substr($normalized, 2);
    }
}
