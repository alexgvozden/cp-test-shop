<?php

namespace App\Support;

class Pricing
{
    public static function vatRate(): int
    {
        return (int) config('shop.vat_rate', 20);
    }

    /**
     * The VAT portion already included in a gross amount in pence.
     */
    public static function vatIncluded(int $grossCents): int
    {
        $net = (int) round($grossCents * 100 / (100 + self::vatRate()));

        return $grossCents - $net;
    }

    public static function deliveryCents(string $method, int $discountedSubtotalCents): int
    {
        if ($discountedSubtotalCents <= 0) {
            return 0;
        }

        if ($method === 'express') {
            return (int) config('shop.express_delivery_cents', 795);
        }

        if ($discountedSubtotalCents >= (int) config('shop.free_delivery_threshold_cents', 4000)) {
            return 0;
        }

        return (int) config('shop.standard_delivery_cents', 495);
    }

    public static function deliveryLabel(string $method): string
    {
        return $method === 'express'
            ? 'Express delivery (1–2 working days)'
            : 'Standard delivery (3–5 working days)';
    }
}
