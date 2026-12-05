<?php

return [
    'navigation' => 'DPH',
    'settings' => [
        'section_eu' => 'Predaj do iných krajín EÚ',
        'section_eu_help' => 'Platí pre doručenie tovaru do inej krajiny EÚ. Pri osobnom odbere sa vždy účtuje DPH krajiny obchodu.',
        'reverse_charge' => 'Prenesenie daňovej povinnosti pre firmy',
        'reverse_charge_help' => 'Firma z inej krajiny EÚ s IČ DPH overeným v systéme VIES nakúpi bez DPH. Ak VIES nie je dostupný, DPH sa účtuje.',
        'oss' => 'Režim OSS (DPH krajiny zákazníka)',
        'oss_help' => 'Spotrebiteľom v iných krajinách EÚ sa účtuje DPH ich krajiny. Sadzby nastavíte pri sadzbách DPH (Nastavenia → Sadzby DPH).',
        'oss_keep_gross' => 'Ponechať rovnakú konečnú cenu',
        'oss_keep_gross_help' => 'Zákazník zaplatí rovnakú cenu ako doma, mení sa iba rozpis DPH. Ak vypnete, cena sa prepočíta z ceny bez DPH.',
        'fill_eu_rates' => 'Predvyplniť sadzby EÚ',
        'fill_eu_rates_help' => 'Doplní chýbajúce sadzby ostatných krajín EÚ (predvolená sadzba = základné sadzby, ostatné = prvé znížené). Údaje skontrolujte.',
        'fill_eu_rates_done' => 'Doplnené sadzby: :count',
        'vat_payer' => 'Som platiteľ DPH',
        'vat_payer_help' => 'Ak nie ste platiteľ DPH, ceny sa uvádzajú bez rozpisu DPH a na dokladoch bude „Nie je platiteľ DPH".',
        'prices_include_vat' => 'Ceny zadávam vrátane DPH',
        'prices_include_vat_help' => 'Keď je vypnuté, ceny produktov zadávate bez DPH a obchod k nim pripočíta DPH podľa sadzby produktu.',
    ],
    'rates' => [
        'country_rates' => 'Sadzby v iných krajinách EÚ',
        'country_rates_help' => 'Pre režim OSS. Kód krajiny (napr. CZ, DE) a sadzba v percentách.',
        'country' => 'Krajina (kód)',
        'add_country_rate' => 'Pridať krajinu',
        'label' => 'Sadzba DPH',
        'plural' => 'Sadzby DPH',
        'name' => 'Názov',
        'rate' => 'Sadzba',
        'position' => 'Poradie',
        'is_default' => 'Predvolená',
        'is_default_help' => 'Použije sa pre produkty bez vybranej sadzby a pre dopravu a platbu.',
    ],

    'settings_tiles' => [
        'tax' => [
            'description' => 'Platiteľ DPH, ceny s DPH alebo bez a predaj do EÚ.',
            'keywords' => 'dph platiteľ oss reverse charge vies',
        ],
        'tax_rates' => [
            'description' => 'Sadzby DPH pre jednotlivé krajiny.',
            'keywords' => 'sadzba dph percento krajina',
        ],
    ],
];
