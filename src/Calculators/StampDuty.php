<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Calculators;

use FiqAhmad\MalaysiaPropertyCalculator\Support\TieredCalculator;

class StampDuty
{
    /**
     * Calculate MOT (Memorandum of Transfer) stamp duty.
     *
     * @param  float  $price  Purchase price or market value, whichever is higher (caller's responsibility to determine).
     * @param  array{is_foreigner?: bool, is_commercial?: bool, is_first_time_buyer?: bool}  $options
     *         is_foreigner: use the flat foreigner rate (residential only — ignored if is_commercial is true).
     *         is_commercial: commercial/industrial property always uses the tiered rate, even for foreigners.
     *         is_first_time_buyer: apply the first-time buyer exemption if the price qualifies.
     * @return array{total: float, exempt: bool, rate_basis: string, breakdown: array}
     */
    public static function mot(float $price, array $options = []): array
    {
        $isForeigner = $options['is_foreigner'] ?? false;
        $isCommercial = $options['is_commercial'] ?? false;
        $isFirstTimeBuyer = $options['is_first_time_buyer'] ?? false;

        if ($isFirstTimeBuyer && ! $isForeigner && self::qualifiesForFirstTimeExemption($price)) {
            return [
                'total' => 0.0,
                'exempt' => true,
                'rate_basis' => 'first_time_buyer_exemption',
                'breakdown' => [],
            ];
        }

        if ($isForeigner && ! $isCommercial) {
            $rate = config('malaysia-property-calculator.foreigner_flat_rate', 0.08);
            $total = round($price * $rate, 2);

            return [
                'total' => $total,
                'exempt' => false,
                'rate_basis' => 'foreigner_flat_rate',
                'breakdown' => [[
                    'ceiling' => null,
                    'rate' => $rate,
                    'taxable' => $price,
                    'amount' => $total,
                ]],
            ];
        }

        $tiers = config('malaysia-property-calculator.mot_tiers', []);
        $result = TieredCalculator::calculate($price, $tiers);

        return [
            'total' => $result['total'],
            'exempt' => false,
            'rate_basis' => 'tiered',
            'breakdown' => $result['breakdown'],
        ];
    }

    /**
     * Calculate loan agreement stamp duty (flat rate on the loan/financing amount).
     *
     * @param  float  $loanAmount
     * @param  array{is_first_time_buyer?: bool, property_price?: float}  $options
     *         Pass property_price alongside is_first_time_buyer so the exemption
     *         threshold (checked against the property price, not the loan amount)
     *         can be evaluated.
     */
    public static function loanAgreement(float $loanAmount, array $options = []): array
    {
        $isFirstTimeBuyer = $options['is_first_time_buyer'] ?? false;
        $propertyPrice = $options['property_price'] ?? $loanAmount;

        if ($isFirstTimeBuyer && self::qualifiesForFirstTimeExemption($propertyPrice)) {
            return [
                'total' => 0.0,
                'exempt' => true,
                'rate_basis' => 'first_time_buyer_exemption',
            ];
        }

        $rate = config('malaysia-property-calculator.loan_agreement_rate', 0.005);

        return [
            'total' => round($loanAmount * $rate, 2),
            'exempt' => false,
            'rate_basis' => 'flat',
        ];
    }

    private static function qualifiesForFirstTimeExemption(float $price): bool
    {
        $exemption = config('malaysia-property-calculator.first_time_buyer_exemption', []);
        $ceiling = $exemption['price_ceiling'] ?? null;
        $expiresOn = $exemption['expires_on'] ?? null;

        if ($ceiling === null || $price > $ceiling) {
            return false;
        }

        if ($expiresOn && new \DateTimeImmutable('now') > new \DateTimeImmutable($expiresOn)) {
            return false;
        }

        return true;
    }
}
