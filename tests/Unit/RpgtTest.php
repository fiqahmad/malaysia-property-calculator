<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Tests\Unit;

use FiqAhmad\MalaysiaPropertyCalculator\Calculators\Rpgt;
use FiqAhmad\MalaysiaPropertyCalculator\Tests\TestCase;
use InvalidArgumentException;

class RpgtTest extends TestCase
{
    public function test_citizen_disposal_at_exactly_six_years_is_tax_free(): void
    {
        $result = Rpgt::calculate(
            acquisitionPrice: 400_000,
            disposalPrice: 600_000,
            acquisitionDate: '2020-01-01',
            disposalDate: '2026-01-01', // exactly 6 years
            category: Rpgt::CATEGORY_CITIZEN,
        );

        $this->assertSame(6, $result['holding_years']);
        $this->assertSame(0.0, $result['rate']);
        $this->assertSame(0.0, $result['tax_payable']);
        $this->assertSame(200000.0, $result['chargeable_gain']);
    }

    public function test_citizen_disposal_at_exactly_four_years_falls_in_year_four_band(): void
    {
        $result = Rpgt::calculate(
            acquisitionPrice: 450_000,
            disposalPrice: 580_000,
            acquisitionDate: '2022-03-01',
            disposalDate: '2026-03-01', // exactly 4 years
            category: Rpgt::CATEGORY_CITIZEN,
        );

        $this->assertSame(4, $result['holding_years']);
        $this->assertSame(0.20, $result['rate']);
        $this->assertSame(130000.0, $result['chargeable_gain']);
        $this->assertSame(13000.0, $result['exemption']); // 10% of gain > flat RM10,000
        $this->assertSame(117000.0, $result['taxable_gain']);
        $this->assertSame(23400.0, $result['tax_payable']);
    }

    public function test_citizen_disposal_one_day_after_four_year_anniversary_falls_in_year_five(): void
    {
        $result = Rpgt::calculate(
            acquisitionPrice: 450_000,
            disposalPrice: 580_000,
            acquisitionDate: '2022-03-01',
            disposalDate: '2026-03-02', // one day past the 4-year mark
            category: Rpgt::CATEGORY_CITIZEN,
        );

        $this->assertSame(5, $result['holding_years']);
        $this->assertSame(0.15, $result['rate']);
    }

    public function test_foreigner_pays_flat_30_percent_within_first_five_years(): void
    {
        $result = Rpgt::calculate(
            acquisitionPrice: 800_000,
            disposalPrice: 1_000_000,
            acquisitionDate: '2023-01-01',
            disposalDate: '2025-06-01',
            category: Rpgt::CATEGORY_FOREIGNER,
        );

        $this->assertSame(3, $result['holding_years']);
        $this->assertSame(0.30, $result['rate']);
        $this->assertSame(54000.0, $result['tax_payable']);
    }

    public function test_foreigner_never_reaches_zero_percent_even_after_six_years(): void
    {
        $result = Rpgt::calculate(
            acquisitionPrice: 500_000,
            disposalPrice: 700_000,
            acquisitionDate: '2018-01-01',
            disposalDate: '2026-01-01',
            category: Rpgt::CATEGORY_FOREIGNER,
        );

        $this->assertSame(0.10, $result['rate']);
        $this->assertGreaterThan(0, $result['tax_payable']);
    }

    public function test_company_never_reaches_zero_percent_and_gets_no_individual_exemption(): void
    {
        $result = Rpgt::calculate(
            acquisitionPrice: 500_000,
            disposalPrice: 700_000,
            acquisitionDate: '2018-01-01',
            disposalDate: '2026-01-01',
            category: Rpgt::CATEGORY_COMPANY,
        );

        $this->assertSame(0.10, $result['rate']);
        $this->assertSame(0.0, $result['exemption']);
        $this->assertSame(20000.0, $result['tax_payable']); // 200,000 * 10%, no exemption
    }

    public function test_allowable_expenses_reduce_the_chargeable_gain(): void
    {
        $result = Rpgt::calculate(
            acquisitionPrice: 400_000,
            disposalPrice: 600_000,
            acquisitionDate: '2023-01-01',
            disposalDate: '2025-01-01',
            category: Rpgt::CATEGORY_CITIZEN,
            allowableExpenses: 50_000,
        );

        // Gross gain would be 200,000; expenses reduce it to 150,000.
        $this->assertSame(150000.0, $result['chargeable_gain']);
    }

    public function test_it_rejects_an_invalid_category(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rpgt::calculate(400_000, 600_000, '2020-01-01', '2026-01-01', 'tourist');
    }

    public function test_it_rejects_a_disposal_date_before_the_acquisition_date(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Rpgt::calculate(400_000, 600_000, '2026-01-01', '2020-01-01');
    }
}
