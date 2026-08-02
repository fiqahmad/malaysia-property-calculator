<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Tests\Unit;

use FiqAhmad\MalaysiaPropertyCalculator\Calculators\StampDuty;
use FiqAhmad\MalaysiaPropertyCalculator\Tests\TestCase;

class StampDutyTest extends TestCase
{
    public function test_mot_on_rm500000_citizen_property(): void
    {
        // 1% * 100,000 + 2% * 400,000 = 1,000 + 8,000 = 9,000
        $result = StampDuty::mot(500_000);

        $this->assertSame(9000.0, $result['total']);
        $this->assertSame('tiered', $result['rate_basis']);
    }

    public function test_mot_on_rm600000_citizen_property(): void
    {
        // 1% * 100,000 + 2% * 400,000 + 3% * 100,000 = 1,000 + 8,000 + 3,000 = 12,000
        $result = StampDuty::mot(600_000);

        $this->assertSame(12000.0, $result['total']);
    }

    public function test_mot_on_rm1_5m_citizen_property(): void
    {
        // 1%*100k + 2%*400k + 3%*500k + 4%*500k = 1,000+8,000+15,000+20,000 = 44,000
        $result = StampDuty::mot(1_500_000);

        $this->assertSame(44000.0, $result['total']);
    }

    public function test_mot_foreigner_flat_rate_on_residential(): void
    {
        // 8% flat on RM1,500,000 = 120,000
        $result = StampDuty::mot(1_500_000, ['is_foreigner' => true]);

        $this->assertSame(120000.0, $result['total']);
        $this->assertSame('foreigner_flat_rate', $result['rate_basis']);
    }

    public function test_foreigner_commercial_property_uses_tiered_rate_not_flat(): void
    {
        $result = StampDuty::mot(1_500_000, ['is_foreigner' => true, 'is_commercial' => true]);

        $this->assertSame(44000.0, $result['total']);
        $this->assertSame('tiered', $result['rate_basis']);
    }

    public function test_first_time_buyer_exemption_applies_at_threshold(): void
    {
        $result = StampDuty::mot(500_000, ['is_first_time_buyer' => true]);

        $this->assertSame(0.0, $result['total']);
        $this->assertTrue($result['exempt']);
    }

    public function test_first_time_buyer_exemption_does_not_apply_above_threshold(): void
    {
        $result = StampDuty::mot(500_001, ['is_first_time_buyer' => true]);

        $this->assertFalse($result['exempt']);
        $this->assertGreaterThan(0, $result['total']);
    }

    public function test_first_time_buyer_exemption_never_applies_to_foreigners(): void
    {
        $result = StampDuty::mot(500_000, ['is_first_time_buyer' => true, 'is_foreigner' => true]);

        $this->assertFalse($result['exempt']);
    }

    public function test_loan_agreement_duty_is_flat_half_percent(): void
    {
        // 0.5% * 450,000 = 2,250
        $result = StampDuty::loanAgreement(450_000);

        $this->assertSame(2250.0, $result['total']);
    }

    public function test_loan_agreement_duty_exempt_for_first_time_buyer_within_threshold(): void
    {
        $result = StampDuty::loanAgreement(450_000, [
            'is_first_time_buyer' => true,
            'property_price' => 500_000,
        ]);

        $this->assertSame(0.0, $result['total']);
        $this->assertTrue($result['exempt']);
    }
}
