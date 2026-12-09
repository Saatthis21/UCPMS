<?php

namespace App\Services;

/**
 * Determines a provisional or confirmed UCPMS procurement value category.
 * This class does not grant approval or authorize any route by itself.
 */
final class ProcurementValueClassifier
{
    public const DELEGATED_LIMIT_CENTS = 2_000_000; // RM20,000.00
    public const DIRECT_PURCHASE_LIMIT_CENTS = 5_000_000; // RM50,000.00

    public static function cents(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public static function routingCents(
        int|float|string $estimatedAmount,
        int|float|string|null $quotationAmount = null
    ): int {
        $estimatedCents = self::cents($estimatedAmount);

        return $quotationAmount === null
            ? $estimatedCents
            : max($estimatedCents, self::cents($quotationAmount));
    }

    /** Returns lower, higher, or outside_scope. */
    public static function category(
        int|float|string $estimatedAmount,
        int|float|string|null $quotationAmount = null
    ): string {
        $routingCents = self::routingCents($estimatedAmount, $quotationAmount);

        if (
            self::cents($estimatedAmount) <= 0
            || ($quotationAmount !== null && self::cents($quotationAmount) <= 0)
            || $routingCents > self::DIRECT_PURCHASE_LIMIT_CENTS
        ) {
            return 'outside_scope';
        }

        return $routingCents <= self::DELEGATED_LIMIT_CENTS
            ? 'lower'
            : 'higher';
    }

    public static function isLowerValue(
        int|float|string $estimatedAmount,
        int|float|string $quotationAmount
    ): bool {
        return self::cents($estimatedAmount) > 0
            && self::cents($quotationAmount) > 0
            && self::category($estimatedAmount, $quotationAmount) === 'lower';
    }
}
