<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Tests\Unit;

use FiqAhmad\MalaysiaPropertyCalculator\Calculators\PropertyTransaction;
use FiqAhmad\MalaysiaPropertyCalculator\Tests\TestCase;

class PropertyTransactionTest extends TestCase
{
    public function test_full_upfront_cost_breakdown_for_a_typical_purchase(): void
    {
        // RM500,000 property, RM450,000 loan (90% financing), not first-time buyer
        $result = PropertyTransaction::purchaseCosts(500_000, 450_000);

        $this->assertSame(9000.0, $result['mot_stamp_duty']['total']);
        $this->assertSame(2250.0, $result['loan_agreement_stamp_duty']['total']);
        $this->assertSame(9500.0, $result['legal_fees']['total']); // 5,000 SPA + 4,500 loan agreement

        // 9,000 + 2,250 + 9,500 = 20,750
        $this->assertSame(20750.0, $result['total_upfront_cost']);
    }

    public function test_first_time_buyer_exemption_reduces_total_upfront_cost(): void
    {
        $withExemption = PropertyTransaction::purchaseCosts(500_000, 450_000, ['is_first_time_buyer' => true]);
        $without = PropertyTransaction::purchaseCosts(500_000, 450_000);

        $this->assertSame(0.0, $withExemption['mot_stamp_duty']['total']);
        $this->assertSame(0.0, $withExemption['loan_agreement_stamp_duty']['total']);
        $this->assertLessThan($without['total_upfront_cost'], $withExemption['total_upfront_cost']);

        // Only legal fees remain (not exempted): 9,500
        $this->assertSame(9500.0, $withExemption['total_upfront_cost']);
    }

    public function test_cash_purchase_with_no_loan_excludes_loan_costs(): void
    {
        $result = PropertyTransaction::purchaseCosts(500_000);

        $this->assertSame(0.0, $result['loan_agreement_stamp_duty']['total']);
        $this->assertSame(0.0, $result['legal_fees']['loan_agreement']['total']);
    }
}
