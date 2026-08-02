<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Rates current as of
    |--------------------------------------------------------------------------
    |
    | All rates below reflect Malaysia's Budget 2026 changes (effective
    | 1 January 2026). Tax rates change with the Budget cycle — if a new
    | Budget changes any of these, update this file rather than waiting
    | on a package release. See README "Keeping rates current".
    |
    | Sources: Stamp Act 1949 (First Schedule, Items 22(1) & 32(a));
    | Real Property Gains Tax Act 1976, Schedule 5; Solicitors'
    | Remuneration Order 2023.
    |
    */
    'rates_as_of' => '2026-01-01',

    /*
    |--------------------------------------------------------------------------
    | MOT (Memorandum of Transfer) Stamp Duty — Item 32(a)
    |--------------------------------------------------------------------------
    |
    | Tiered ad valorem duty on the instrument of transfer. Applies to
    | Malaysian citizens and permanent residents on the higher of purchase
    | price or assessed market value. Each tier is defined as
    | [ceiling in RM (null = no ceiling), rate as a decimal].
    |
    */
    'mot_tiers' => [
        [100_000, 0.01],
        [500_000, 0.02],
        [1_000_000, 0.03],
        [null, 0.04],
    ],

    /*
    |--------------------------------------------------------------------------
    | Foreigner Flat MOT Rate
    |--------------------------------------------------------------------------
    |
    | Effective 1 January 2026 (Budget 2026): a flat rate replaces the
    | tiered scale for non-citizens and foreign-owned companies buying
    | RESIDENTIAL property. Malaysian permanent residents are excluded
    | and use the standard tiered rate above. Commercial/industrial
    | property is NOT subject to this flat rate — it uses the tiered
    | scale for all buyers regardless of citizenship.
    |
    */
    'foreigner_flat_rate' => 0.08,

    /*
    |--------------------------------------------------------------------------
    | Loan Agreement Stamp Duty — Item 22(1)
    |--------------------------------------------------------------------------
    |
    | Flat rate on the loan/financing amount. Same for all buyer
    | categories.
    |
    */
    'loan_agreement_rate' => 0.005,

    /*
    |--------------------------------------------------------------------------
    | First-Time Buyer Exemption
    |--------------------------------------------------------------------------
    |
    | Full exemption on both MOT and loan agreement stamp duty for
    | Malaysian citizen first-time buyers on residential property up to
    | this threshold. Extended by Budget 2026 through 31 December 2027.
    |
    */
    'first_time_buyer_exemption' => [
        'price_ceiling' => 500_000,
        'expires_on' => '2027-12-31',
    ],

    /*
    |--------------------------------------------------------------------------
    | Legal Fees — Solicitors' Remuneration Order 2023
    |--------------------------------------------------------------------------
    |
    | Same tiered structure applies to both SPA (sale and purchase
    | agreement) and loan agreement legal fees, calculated separately
    | against the property price and loan amount respectively.
    |
    */
    'legal_fee_tiers' => [
        [500_000, 0.01],
        [1_000_000, 0.008],
        [3_000_000, 0.007],
        [5_000_000, 0.006],
        [null, 0.005],
    ],
    'legal_fee_minimum' => 500,

    /*
    |--------------------------------------------------------------------------
    | RPGT — Real Property Gains Tax Act 1976, Schedule 5
    |--------------------------------------------------------------------------
    |
    | Rate by disposer category and holding period in completed years.
    | Key is the holding year band; value is the rate. `6` in each table
    | means "year 6 and beyond" (i.e. the final, permanent rate).
    |
    */
    'rpgt_rates' => [
        'citizen' => [1 => 0.30, 2 => 0.30, 3 => 0.30, 4 => 0.20, 5 => 0.15, 6 => 0.00],
        'company' => [1 => 0.30, 2 => 0.30, 3 => 0.30, 4 => 0.20, 5 => 0.15, 6 => 0.10],
        'foreigner' => [1 => 0.30, 2 => 0.30, 3 => 0.30, 4 => 0.30, 5 => 0.30, 6 => 0.10],
    ],

    /*
    |--------------------------------------------------------------------------
    | RPGT General Exemption
    |--------------------------------------------------------------------------
    |
    | Every individual disposer (citizen, PR, or foreigner — NOT
    | companies) gets the greater of a flat amount or a percentage of
    | the chargeable gain exempted before the rate is applied.
    |
    */
    'rpgt_individual_exemption' => [
        'flat' => 10_000,
        'percentage' => 0.10,
    ],

];
