<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Calculators;

class PropertyTransaction
{
    /**
     * Full upfront cost breakdown for a purchase: MOT stamp duty, loan
     * agreement stamp duty, and legal fees on both.
     *
     * @param  array{is_foreigner?: bool, is_commercial?: bool, is_first_time_buyer?: bool}  $options
     * @return array{
     *     mot_stamp_duty: array,
     *     loan_agreement_stamp_duty: array,
     *     legal_fees: array,
     *     total_upfront_cost: float,
     * }
     */
    public static function purchaseCosts(float $price, float $loanAmount = 0, array $options = []): array
    {
        $mot = StampDuty::mot($price, $options);
        $loanDuty = $loanAmount > 0
            ? StampDuty::loanAgreement($loanAmount, [
                'is_first_time_buyer' => $options['is_first_time_buyer'] ?? false,
                'property_price' => $price,
            ])
            : ['total' => 0.0, 'exempt' => false, 'rate_basis' => 'n/a'];

        $legalFees = LegalFees::forTransaction($price, $loanAmount);

        $total = round($mot['total'] + $loanDuty['total'] + $legalFees['total'], 2);

        return [
            'mot_stamp_duty' => $mot,
            'loan_agreement_stamp_duty' => $loanDuty,
            'legal_fees' => $legalFees,
            'total_upfront_cost' => $total,
        ];
    }
}
