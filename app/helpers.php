<?php

if (! function_exists('idr')) {
    /**
     * Format a numeric value as Indonesian Rupiah.
     *
     * Examples:
     *   idr(2000000)        → "Rp 2.000.000"
     *   idr(2000000, false) → "2.000.000"
     *   idr(null)           → "Rp 0"
     */
    function idr(mixed $amount, bool $showPrefix = true): string
    {
        if ($amount === null || $amount === '') {
            return $showPrefix ? 'Rp 0' : '0';
        }

        $formatted = number_format((float) $amount, 0, ',', '.');

        return $showPrefix ? 'Rp ' . $formatted : $formatted;
    }
}
