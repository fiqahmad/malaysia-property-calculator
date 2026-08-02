# Contributing

## The most valuable contribution: rate accuracy

This package is only as useful as its rates are current. Malaysia's Budget cycle changes stamp duty, RPGT, and exemption thresholds most years. If you spot a rate that's changed:

1. Open an issue (or PR directly) citing the source — a Budget speech, LHDN circular, Stamp Act amendment, or Federal Gazette notice
2. Update the relevant value in `config/malaysia-property-calculator.php`
3. Add/update the corresponding test with the new expected figure
4. Update the "Rate summary" section in the README

## Other ways to help

1. **Missing scenarios.** Family-transfer remissions, the once-in-a-lifetime RPGT private residence exemption, and state-specific consent fees for foreign buyers aren't modeled yet — see the Roadmap in the README.
2. **Edge cases.** Zero-price disposals, exact-boundary dates, negative gains — if you find a case that produces a wrong or confusing result, open an issue with the exact inputs.
3. **Bug fixes.**

## Development setup

```bash
git clone https://github.com/<your-fork>/laravel-malaysia-property-calculator.git
cd laravel-malaysia-property-calculator
composer install
vendor/bin/phpunit
```

Uses [Orchestra Testbench](https://github.com/orchestral/testbench) against an in-memory app — no full Laravel install needed.

## Pull request checklist

- [ ] `vendor/bin/phpunit` passes
- [ ] New/changed rates cite an official source in the PR description
- [ ] A test covers the specific number you're changing or adding
- [ ] README "Rate summary" updated if a headline rate changed

## Code style

PSR-12, consistent with the surrounding code. No enforced formatter.

## A note on accuracy

Property tax calculations affect real financial decisions. Please don't guess at a rate or copy a number from an unverified blog post — cite the statute, the gazette, or an official LHDN/Budget source. If you're not sure a rate is right, say so in the PR rather than asserting it confidently.
