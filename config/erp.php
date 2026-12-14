<?php

/*
 * Phase 2 ERP settings (SRS §5.3–5.6).
 */
return [

    // Default credit period (days) when the customer has no payment terms set.
    'default_payment_terms_days' => (int) env('ERP_PAYMENT_TERMS_DAYS', 30),

    // Default warranty when a product has none configured (FR-2P-5.3).
    'default_warranty_months' => 12,

    // Receivables aging buckets in days outstanding (FR-2P-4.2).
    'aging_buckets' => [
        '0-15' => [0, 15],
        '16-30' => [16, 30],
        '31-60' => [31, 60],
        '60+' => [61, null],
    ],

    // The Central Warehouse created on first run (FR-2P-5.1).
    'central_warehouse' => ['code' => 'CHN-WH', 'name' => 'Central Warehouse (Chennai)'],

    // Ledger names used in Tally Prime XML exports (FR-2P-6.1). Match these to the ledgers in your Tally company.
    'tally' => [
        'company' => env('TALLY_COMPANY', ''),
        'sales_ledger' => env('TALLY_SALES_LEDGER', 'Sales - GST'),
        'cgst_ledger' => env('TALLY_CGST_LEDGER', 'Output CGST'),
        'sgst_ledger' => env('TALLY_SGST_LEDGER', 'Output SGST'),
        'igst_ledger' => env('TALLY_IGST_LEDGER', 'Output IGST'),
        'round_off_ledger' => env('TALLY_ROUND_OFF_LEDGER', 'Round Off'),
        'bank_ledger' => env('TALLY_BANK_LEDGER', 'Bank Account'),
        'tds_ledger' => env('TALLY_TDS_LEDGER', 'TDS Receivable'),
        'debtors_group' => 'Sundry Debtors',
    ],

    'payment_modes' => ['NEFT' => 'NEFT', 'RTGS' => 'RTGS', 'IMPS' => 'IMPS', 'UPI' => 'UPI', 'Cheque' => 'Cheque', 'Cash' => 'Cash', 'TDS' => 'TDS (deducted at source)'],
];
