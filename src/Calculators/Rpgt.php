<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Calculators;

use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

class Rpgt
{
    public const CATEGORY_CITIZEN = 'citizen';

    public const CATEGORY_COMPANY = 'company';

    public const CATEGORY_FOREIGNER = 'foreigner';

    /**
     * Calculate Real Property Gains Tax on a disposal.
     *
     * @param  float  $acquisitionPrice  Original purchase price.
     * @param  float  $disposalPrice  Sale price.
     * @param  \DateTimeInterface|string  $acquisitionDate
     * @param  \DateTimeInterface|string  $disposalDate
     * @param  string  $category  One of self::CATEGORY_*. 'citizen' also covers Malaysian permanent residents.
     * @param  float  $allowableExpenses  Renovation, legal fees, agent commission, and other allowable
     *         costs (per LHDN's allowable expense rules) that reduce the chargeable gain.
     * @return array{
     *     holding_years: int,
     *     rate: float,
     *     chargeable_gain: float,
     *     exemption: float,
     *     taxable_gain: float,
     *     tax_payable: float,
     * }
     */
    public static function calculate(
        float $acquisitionPrice,
        float $disposalPrice,
        DateTimeInterface|string $acquisitionDate,
        DateTimeInterface|string $disposalDate,
        string $category = self::CATEGORY_CITIZEN,
        float $allowableExpenses = 0.0,
    ): array {
        self::assertValidCategory($category);

        $acquisition = self::toDateTime($acquisitionDate);
        $disposal = self::toDateTime($disposalDate);

        if ($disposal < $acquisition) {
            throw new InvalidArgumentException('Disposal date cannot be before the acquisition date.');
        }

        $holdingYears = self::completedHoldingYears($acquisition, $disposal);
        $rate = self::rateFor($category, $holdingYears);

        $grossGain = max($disposalPrice - $acquisitionPrice - $allowableExpenses, 0.0);

        $exemption = 0.0;
        if ($category !== self::CATEGORY_COMPANY) {
            $exemption = self::individualExemption($grossGain);
        }

        $taxableGain = max($grossGain - $exemption, 0.0);
        $taxPayable = round($taxableGain * $rate, 2);

        return [
            'holding_years' => $holdingYears,
            'rate' => $rate,
            'chargeable_gain' => round($grossGain, 2),
            'exemption' => round($exemption, 2),
            'taxable_gain' => round($taxableGain, 2),
            'tax_payable' => $taxPayable,
        ];
    }

    /**
     * The LHDN holding-year band: the smallest N (1-6) such that the
     * disposal falls on or before the Nth anniversary of acquisition.
     * A disposal on the exact 4-year anniversary is "Year 4" (not more
     * than 4 years); one day later is "Year 5". Capped at 6, which
     * covers "more than 5 years" (the final, permanent rate band).
     */
    public static function completedHoldingYears(DateTimeImmutable $acquisition, DateTimeImmutable $disposal): int
    {
        for ($years = 1; $years < 6; $years++) {
            if ($disposal <= $acquisition->modify("+{$years} years")) {
                return $years;
            }
        }

        return 6;
    }

    private static function toDateTime(DateTimeInterface|string $date): DateTimeImmutable
    {
        return $date instanceof DateTimeImmutable
            ? $date
            : new DateTimeImmutable(is_string($date) ? $date : $date->format('Y-m-d'));
    }

    private static function rateFor(string $category, int $holdingYears): float
    {
        $rates = config("malaysia-property-calculator.rpgt_rates.{$category}", []);
        $band = min($holdingYears, 6);

        return $rates[$band] ?? 0.0;
    }

    private static function individualExemption(float $grossGain): float
    {
        $config = config('malaysia-property-calculator.rpgt_individual_exemption', []);
        $flat = $config['flat'] ?? 10_000;
        $percentage = $config['percentage'] ?? 0.10;

        return max($flat, $grossGain * $percentage);
    }

    private static function assertValidCategory(string $category): void
    {
        if (! in_array($category, [self::CATEGORY_CITIZEN, self::CATEGORY_COMPANY, self::CATEGORY_FOREIGNER], true)) {
            throw new InvalidArgumentException("Invalid RPGT category: {$category}");
        }
    }
}
