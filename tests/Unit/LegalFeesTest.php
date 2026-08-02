<?php

namespace FiqAhmad\MalaysiaPropertyCalculator\Tests\Unit;

use FiqAhmad\MalaysiaPropertyCalculator\Calculators\LegalFees;
use FiqAhmad\MalaysiaPropertyCalculator\Tests\TestCase;

class LegalFeesTest extends TestCase
{
    public function test_legal_fees_on_rm500000(): void
    {
        // 1% * 500,000 = 5,000
        $result = LegalFees::calculate(500_000);

        $this->assertSame(5000.0, $result['total']);
    }

    public function test_legal_fees_on_rm800000(): void
    {
        // 1%*500,000 + 0.8%*300,000 = 5,000 + 2,400 = 7,400
        $result = LegalFees::calculate(800_000);

        $this->assertSame(7400.0, $result['total']);
    }

    public function test_legal_fees_on_rm2m(): void
    {
        // 1%*500k + 0.8%*500k + 0.7%*1,000,000 = 5,000 + 4,000 + 7,000 = 16,000
        $result = LegalFees::calculate(2_000_000);

        $this->assertSame(16000.0, $result['total']);
    }

    public function test_legal_fees_never_go_below_the_minimum(): void
    {
        // 1% * 10,000 = 100, but minimum fee is RM500
        $result = LegalFees::calculate(10_000);

        $this->assertSame(500.0, $result['total']);
    }

    public function test_for_transaction_combines_spa_and_loan_agreement_fees(): void
    {
        $result = LegalFees::forTransaction(500_000, 450_000);

        // SPA: 1%*500,000 = 5,000
        // Loan: 1%*450,000 = 4,500
        $this->assertSame(5000.0, $result['spa']['total']);
        $this->assertSame(4500.0, $result['loan_agreement']['total']);
        $this->assertSame(9500.0, $result['total']);
    }

    public function test_for_transaction_with_no_loan_only_charges_spa_fees(): void
    {
        $result = LegalFees::forTransaction(500_000);

        $this->assertSame(0.0, $result['loan_agreement']['total']);
        $this->assertSame(5000.0, $result['total']);
    }
}
