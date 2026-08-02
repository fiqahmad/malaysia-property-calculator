<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Calculators;

use FiqAhmad\MalaysiaPropertyCalculator\Support\TieredCalculator;

class LegalFees
{
    /**
     * Calculate legal fees under the Solicitors' Remuneration Order 2023.
     * The same tiered scale applies to both the SPA and the loan
     * agreement — call this once for each amount.
     *
     * @param  float  $amount  Property price (for SPA fees) or loan amount (for loan agreement fees).
     * @return array{total: float, breakdown: array}
     */
    public static function calculate(float $amount): array
    {
        $tiers = config('malaysia-property-calculator.legal_fee_tiers', []);
        $minimum = config('malaysia-property-calculator.legal_fee_minimum', 500);

        $result = TieredCalculator::calculate($amount, $tiers);
        $total = max($result['total'], $minimum);

        return [
            'total' => $total,
            'breakdown' => $result['breakdown'],
        ];
    }

    /**
     * Convenience helper: SPA legal fees + loan agreement legal fees in one call.
     *
     * @return array{spa: array, loan_agreement: array, total: float}
     */
    public static function forTransaction(float $propertyPrice, float $loanAmount = 0): array
    {
        $spa = self::calculate($propertyPrice);
        $loan = $loanAmount > 0 ? self::calculate($loanAmount) : ['total' => 0.0, 'breakdown' => []];

        return [
            'spa' => $spa,
            'loan_agreement' => $loan,
            'total' => round($spa['total'] + $loan['total'], 2),
        ];
    }
}
