<?php

use App\Services\CartService;

if (! function_exists('money')) {
    /**
     * Format whole pence as pounds, for example 1250 => "£12.50".
     */
    function money(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';

        return $sign.'£'.number_format(abs($cents) / 100, 2);
    }
}

if (! function_exists('pounds_to_cents')) {
    /**
     * Parse a pounds string such as "8.50" into whole pence without floats.
     * Returns null when the value is not a valid non-negative amount.
     */
    function pounds_to_cents(?string $value): ?int
    {
        $value = trim((string) $value);
        $value = ltrim($value, '£');

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $value, $matches)) {
            return null;
        }

        $pounds = (int) $matches[1];
        $pence = isset($matches[2]) ? (int) str_pad($matches[2], 2, '0') : 0;

        return $pounds * 100 + $pence;
    }
}

if (! function_exists('cents_to_pounds')) {
    /**
     * Format whole pence for staff price fields, for example 850 => "8.50".
     */
    function cents_to_pounds(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}

if (! function_exists('cart')) {
    function cart(): CartService
    {
        return app(CartService::class);
    }
}
