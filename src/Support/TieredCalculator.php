<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Support;

class TieredCalculator
{
    /**
     * Calculate a progressive (marginal-band) charge, plus a breakdown
     * of how much fell into each band.
     *
     * @param  float  $amount  The amount to apply the tiers against.
     * @param  array<int, array{0: int|null, 1: float}>  $tiers  Each tier
     *         is [ceiling in RM (null = no ceiling / final band), rate].
     *         Tiers must be given in ascending ceiling order.
     * @return array{total: float, breakdown: array<int, array{ceiling: int|null, rate: float, taxable: float, amount: float}>}
     */
    public static function calculate(float $amount, array $tiers): array
    {
        $remaining = $amount;
        $floor = 0;
        $total = 0.0;
        $breakdown = [];

        foreach ($tiers as [$ceiling, $rate]) {
            if ($remaining <= 0) {
                break;
            }

            $bandWidth = $ceiling === null ? $remaining : min($remaining, $ceiling - $floor);
            $bandWidth = max($bandWidth, 0);

            $bandAmount = round($bandWidth * $rate, 2);
            $total += $bandAmount;

            if ($bandWidth > 0) {
                $breakdown[] = [
                    'ceiling' => $ceiling,
                    'rate' => $rate,
                    'taxable' => round($bandWidth, 2),
                    'amount' => $bandAmount,
                ];
            }

            $remaining -= $bandWidth;
            $floor = $ceiling ?? $floor;
        }

        return [
            'total' => round($total, 2),
            'breakdown' => $breakdown,
        ];
    }
}
