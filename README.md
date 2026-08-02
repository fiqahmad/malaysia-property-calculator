# Laravel Malaysia Property Calculator

[![Tests](https://github.com/fiqahmad/laravel-malaysia-property-calculator/actions/workflows/tests.yml/badge.svg)](https://github.com/fiqahmad/laravel-malaysia-property-calculator/actions)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md)

Malaysian property transaction cost calculators for Laravel: **MOT stamp duty**, **loan agreement stamp duty**, **legal fees** (Solicitors' Remuneration Order 2023), and **RPGT** (Real Property Gains Tax) — all rate tables published to config, current as of **Budget 2026**.

```php
use FiqAhmad\MalaysiaPropertyCalculator\Calculators\PropertyTransaction;

PropertyTransaction::purchaseCosts(price: 500_000, loanAmount: 450_000);
// => MOT RM9,000 + loan duty RM2,250 + legal fees RM9,500 = RM20,750 total upfront
```

## Why this exists

"Budget 3-4% for stamp duty" is the advice every first-time buyer gets, and it's not precise enough to actually plan around — the tiers, the foreigner flat rate, first-time buyer exemptions, and legal fee scales all interact in ways that are easy to get wrong by hand. This package encodes the actual formulas from the Stamp Act 1949, the Real Property Gains Tax Act 1976, and the Solicitors' Remuneration Order 2023, so any Laravel app — a property portal, a CRM for agents, an internal deal-calculator — can get an exact figure instead of a rough estimate.

Built by a working real estate negotiator, not reverse-engineered from a blog post.

## What's included

| Calculator | Covers |
|---|---|
| `StampDuty::mot()` | Memorandum of Transfer stamp duty — tiered 1-4% for citizens/PRs, flat 8% for foreigners (residential only), first-time buyer exemption |
| `StampDuty::loanAgreement()` | Flat 0.5% loan/financing agreement duty |
| `LegalFees::calculate()` / `forTransaction()` | SPA and loan agreement legal fees under the Solicitors' Remuneration Order 2023 |
| `Rpgt::calculate()` | Real Property Gains Tax by holding period and buyer category (citizen/PR, company, foreigner), with the automatic individual exemption |
| `PropertyTransaction::purchaseCosts()` | Convenience wrapper combining all of the above into one upfront-cost breakdown |

## Installation

```bash
composer require fiqahmad/laravel-malaysia-property-calculator
```

The service provider registers automatically via Laravel package discovery. No migrations, no seeding — this is a pure calculation package.

Optionally publish the config to override rates locally (e.g. if a new Budget changes something before this package is updated):

```bash
php artisan vendor:publish --tag=malaysia-property-calculator-config
```

## Usage

### Full purchase cost breakdown

```php
use FiqAhmad\MalaysiaPropertyCalculator\Calculators\PropertyTransaction;

$costs = PropertyTransaction::purchaseCosts(
    price: 500_000,
    loanAmount: 450_000,
);

$costs['mot_stamp_duty']['total'];              // 9000.0
$costs['loan_agreement_stamp_duty']['total'];    // 2250.0
$costs['legal_fees']['total'];                   // 9500.0
$costs['total_upfront_cost'];                    // 20750.0
```

First-time buyer:

```php
PropertyTransaction::purchaseCosts(500_000, 450_000, ['is_first_time_buyer' => true]);
// MOT and loan duty both fully exempt (property ≤ RM500,000, exemption runs to 31 Dec 2027)
// => total_upfront_cost is legal fees only: 9500.0
```

Foreigner buying residential property:

```php
StampDuty::mot(1_500_000, ['is_foreigner' => true]);
// => flat 8% = RM120,000 (vs RM44,000 tiered for a citizen at the same price)
```

Commercial/industrial property — foreigners use the same tiered rate as everyone else:

```php
StampDuty::mot(1_500_000, ['is_foreigner' => true, 'is_commercial' => true]);
// => RM44,000 (tiered, not the 8% flat rate)
```

### Stamp duty in isolation

```php
use FiqAhmad\MalaysiaPropertyCalculator\Calculators\StampDuty;

StampDuty::mot(600_000);
// [
//     'total' => 12000.0,
//     'exempt' => false,
//     'rate_basis' => 'tiered',
//     'breakdown' => [
//         ['ceiling' => 100000, 'rate' => 0.01, 'taxable' => 100000.0, 'amount' => 1000.0],
//         ['ceiling' => 500000, 'rate' => 0.02, 'taxable' => 400000.0, 'amount' => 8000.0],
//         ['ceiling' => 1000000, 'rate' => 0.03, 'taxable' => 100000.0, 'amount' => 3000.0],
//     ],
// ]

StampDuty::loanAgreement(450_000);
// ['total' => 2250.0, 'exempt' => false, 'rate_basis' => 'flat']
```

### Legal fees in isolation

```php
use FiqAhmad\MalaysiaPropertyCalculator\Calculators\LegalFees;

LegalFees::calculate(800_000);
// ['total' => 7400.0, 'breakdown' => [...]]  — 1%*500k + 0.8%*300k

LegalFees::forTransaction(propertyPrice: 500_000, loanAmount: 450_000);
// ['spa' => [...], 'loan_agreement' => [...], 'total' => 9500.0]
```

### RPGT

```php
use FiqAhmad\MalaysiaPropertyCalculator\Calculators\Rpgt;

Rpgt::calculate(
    acquisitionPrice: 450_000,
    disposalPrice: 580_000,
    acquisitionDate: '2022-03-01',
    disposalDate: '2026-03-01',   // exactly 4 years held
    category: Rpgt::CATEGORY_CITIZEN,
);
// [
//     'holding_years' => 4,
//     'rate' => 0.20,
//     'chargeable_gain' => 130000.0,
//     'exemption' => 13000.0,       // greater of RM10,000 or 10% of gain
//     'taxable_gain' => 117000.0,
//     'tax_payable' => 23400.0,
// ]
```

Categories: `Rpgt::CATEGORY_CITIZEN` (also covers PRs), `Rpgt::CATEGORY_COMPANY`, `Rpgt::CATEGORY_FOREIGNER`. Companies never reach 0% and don't get the individual exemption; foreigners bottom out at 10% (never 0%); citizens/PRs reach 0% from year 6.

Holding-year bands follow LHDN's exact anniversary convention: a disposal on the precise 4-year anniversary is "Year 4," one day later is "Year 5." This boundary case is explicitly covered in the test suite.

## Rate summary (as of Budget 2026, effective 1 Jan 2026)

**MOT stamp duty** (citizens/PRs, tiered): 1% first RM100k · 2% next RM400k · 3% next RM500k · 4% above RM1m
**MOT stamp duty (foreigners, residential)**: flat 8%
**Loan agreement duty**: flat 0.5%
**First-time buyer exemption**: full MOT + loan duty exemption up to RM500,000, through 31 Dec 2027
**Legal fees (SRO 2023)**: 1% first RM500k · 0.8% next RM500k · 0.7% next RM2m · 0.6% next RM2m · 0.5% above RM5m (RM500 minimum)
**RPGT — citizen/PR**: 30% (Y1-3) · 20% (Y4) · 15% (Y5) · 0% (Y6+)
**RPGT — company**: 30% (Y1-3) · 20% (Y4) · 15% (Y5) · 10% (Y6+)
**RPGT — foreigner**: 30% flat (Y1-5) · 10% (Y6+)
**RPGT individual exemption**: greater of RM10,000 or 10% of chargeable gain (not available to companies)

## Keeping rates current

Tax rates change with the Budget cycle. Every rate lives in `config/malaysia-property-calculator.php` — nothing is hardcoded in the calculator classes. If a Budget changes a rate before this package ships an update:

1. Publish the config (`php artisan vendor:publish --tag=malaysia-property-calculator-config`)
2. Edit the relevant value in your app's `config/malaysia-property-calculator.php`
3. Open a PR here with the same change, citing the Budget announcement or gazette

This is the single most valuable kind of contribution to this package — it stays useful only as long as the rates are current.

## Disclaimer

This package implements published statutory formulas as accurately as they could be verified. It is **not** tax or legal advice, and it does not account for every exemption, state-specific consent fee, or edge case (e.g. transfers between family members, deceased estates, government land schemes). Always confirm exact figures with LHDN, a licensed conveyancing solicitor, or a tax agent before relying on a number for an actual transaction.

## Testing

```bash
composer install
vendor/bin/phpunit
```

Every rate and boundary condition in this README is backed by a test with a hand-computed expected value — including the exact-anniversary RPGT boundary, the foreigner-vs-commercial MOT distinction, and the first-time-buyer exemption threshold.

## Roadmap

- [ ] State-specific consent fee estimates (varies by state, especially for foreign buyers)
- [ ] Family-transfer stamp duty remission (50% remission on transfers between spouses/parent-child)
- [ ] Once-in-a-lifetime RPGT private residence exemption helper
- [ ] Optional Filament widget for quick agent-facing calculations

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Rate corrections citing an official source (LHDN, the Stamp Act, a Budget announcement) are the highest-value contribution.

## License

MIT. See [LICENSE.md](LICENSE.md).

---

Made by **Fiq Ahmad** — Senior Real Estate Negotiator turned Laravel developer, building tools for the Malaysian property market.
