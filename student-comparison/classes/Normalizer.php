<?php
/**
 * Normalizer.php
 * Provides normalization routines used by Smart Match:
 *  - Name normalization (case, spacing, punctuation)
 *  - IC / identification number normalization
 *  - Generic string normalization for custom columns
 */

class Normalizer
{
    /**
     * Normalize a student name for smart comparison.
     * Removes extra spaces, dashes, slashes, dots, special chars, and lowercases.
     */
    public static function normalizeName(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        $value = trim($value);
        // Convert to lowercase (multi-byte safe)
        $value = mb_strtolower($value, 'UTF-8');
        // Remove dash, slash, dot, and other punctuation but keep letters/numbers/spaces
        $value = preg_replace('/[\-\/\.\,\_\'\"`]+/u', ' ', $value);
        // Remove any remaining non letter/number/space characters
        $value = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $value);
        // Collapse multiple spaces (including leading/trailing) into single spaces
        $value = preg_replace('/\s+/u', ' ', $value);
        return trim($value);
    }

    /**
     * Normalize an IC / identification number.
     * Strips all non-alphanumeric characters and lowercases letters (for IC that may contain letters).
     * Example: "010101-01-5555", "010101 01 5555", "010101015555" -> "010101015555"
     */
    public static function normalizeIC(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        $value = trim($value);
        // Remove everything except letters and digits
        $value = preg_replace('/[^A-Za-z0-9]+/', '', $value);
        return strtoupper($value);
    }

    /**
     * Validate a Malaysian-style IC number (12 digits, YYMMDD-PB-###G format once normalized).
     * Returns true if the normalized IC looks structurally valid.
     */
    public static function isValidIC(?string $value): bool
    {
        $normalized = self::normalizeIC($value);
        if (strlen($normalized) !== 12 || !ctype_digit($normalized)) {
            return false;
        }
        // Basic date sanity check on YYMMDD portion
        $month = (int) substr($normalized, 2, 2);
        $day   = (int) substr($normalized, 4, 2);
        if ($month < 1 || $month > 12) {
            return false;
        }
        if ($day < 1 || $day > 31) {
            return false;
        }
        return true;
    }

    /**
     * Generic normalization for custom / free-text columns used in comparison.
     */
    public static function normalizeGeneric(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        $value = trim($value);
        $value = mb_strtolower($value, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value);
        return trim($value);
    }

    /**
     * Normalize an email address for comparison.
     */
    public static function normalizeEmail(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        return mb_strtolower(trim($value), 'UTF-8');
    }

    /**
     * Normalize a phone number: keep digits only, strip leading zeros/country code variance is left as-is
     * beyond removing all non-digit characters.
     */
    public static function normalizePhone(?string $value): string
    {
        if ($value === null) {
            return '';
        }
        return preg_replace('/[^0-9]+/', '', $value);
    }

    /**
     * Detect whether a row is effectively empty (all mapped fields blank).
     */
    public static function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }
        return true;
    }
}
