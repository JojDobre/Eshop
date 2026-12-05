<?php

return [
    'navigation' => 'VAT',
    'settings' => [
        'section_eu' => 'Sales to other EU countries',
        'section_eu_help' => 'Applies to goods delivered to another EU country. Store pickup always uses the shop country VAT.',
        'reverse_charge' => 'Reverse charge for businesses',
        'reverse_charge_help' => 'A business from another EU country with a VAT ID verified in VIES buys without VAT. If VIES is unavailable, VAT is charged.',
        'oss' => 'OSS scheme (customer country VAT)',
        'oss_help' => 'Consumers in other EU countries are charged their country VAT. Set the rates on VAT rates (Settings → VAT rates).',
        'oss_keep_gross' => 'Keep the same final price',
        'oss_keep_gross_help' => 'The customer pays the same price as at home, only the VAT split changes. If off, the price is recalculated from the net price.',
        'fill_eu_rates' => 'Prefill EU rates',
        'fill_eu_rates_help' => 'Adds missing rates of other EU countries (default rate = standard rates, others = first reduced rates). Please check the data.',
        'fill_eu_rates_done' => 'Rates added: :count',
        'vat_payer' => 'I am registered for VAT',
        'vat_payer_help' => 'If you are not a VAT payer, prices are shown without a VAT breakdown and documents state “Not a VAT payer”.',
        'prices_include_vat' => 'I enter prices including VAT',
        'prices_include_vat_help' => 'When off, you enter product prices without VAT and the shop adds VAT according to the product rate.',
    ],
    'rates' => [
        'country_rates' => 'Rates in other EU countries',
        'country_rates_help' => 'For the OSS scheme. Country code (e.g. CZ, DE) and rate in percent.',
        'country' => 'Country (code)',
        'add_country_rate' => 'Add country',
        'label' => 'VAT rate',
        'plural' => 'VAT rates',
        'name' => 'Name',
        'rate' => 'Rate',
        'position' => 'Order',
        'is_default' => 'Default',
        'is_default_help' => 'Used for products without a selected rate and for shipping and payment.',
    ],

    'settings_tiles' => [
        'tax' => [
            'description' => 'VAT payer, prices with or without VAT and EU sales.',
            'keywords' => 'vat payer oss reverse charge vies',
        ],
        'tax_rates' => [
            'description' => 'VAT rates for each country.',
            'keywords' => 'vat rate percent country',
        ],
    ],
];
