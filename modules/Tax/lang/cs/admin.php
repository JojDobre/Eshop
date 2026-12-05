<?php

return [
    'navigation' => 'DPH',
    'settings' => [
        'section_eu' => 'Prodej do jiných zemí EU',
        'section_eu_help' => 'Platí pro doručení zboží do jiné země EU. Při osobním odběru se vždy účtuje DPH země obchodu.',
        'reverse_charge' => 'Přenesení daňové povinnosti pro firmy',
        'reverse_charge_help' => 'Firma z jiné země EU s DIČ ověřeným v systému VIES nakoupí bez DPH. Pokud VIES není dostupný, DPH se účtuje.',
        'oss' => 'Režim OSS (DPH země zákazníka)',
        'oss_help' => 'Spotřebitelům v jiných zemích EU se účtuje DPH jejich země. Sazby nastavíte u sazeb DPH (Nastavení → Sazby DPH).',
        'oss_keep_gross' => 'Ponechat stejnou konečnou cenu',
        'oss_keep_gross_help' => 'Zákazník zaplatí stejnou cenu jako doma, mění se jen rozpis DPH. Pokud vypnete, cena se přepočítá z ceny bez DPH.',
        'fill_eu_rates' => 'Předvyplnit sazby EU',
        'fill_eu_rates_help' => 'Doplní chybějící sazby ostatních zemí EU (výchozí sazba = základní sazby, ostatní = první snížené). Údaje zkontrolujte.',
        'fill_eu_rates_done' => 'Doplněné sazby: :count',
        'vat_payer' => 'Jsem plátce DPH',
        'vat_payer_help' => 'Pokud nejste plátce DPH, ceny se uvádějí bez rozpisu DPH a na dokladech bude „Není plátce DPH".',
        'prices_include_vat' => 'Ceny zadávám včetně DPH',
        'prices_include_vat_help' => 'Když je vypnuto, ceny produktů zadáváte bez DPH a obchod k nim připočte DPH podle sazby produktu.',
    ],
    'rates' => [
        'country_rates' => 'Sazby v jiných zemích EU',
        'country_rates_help' => 'Pro režim OSS. Kód země (např. CZ, DE) a sazba v procentech.',
        'country' => 'Země (kód)',
        'add_country_rate' => 'Přidat zemi',
        'label' => 'Sazba DPH',
        'plural' => 'Sazby DPH',
        'name' => 'Název',
        'rate' => 'Sazba',
        'position' => 'Pořadí',
        'is_default' => 'Výchozí',
        'is_default_help' => 'Použije se pro produkty bez vybrané sazby a pro dopravu a platbu.',
    ],

    'settings_tiles' => [
        'tax' => [
            'description' => 'Plátce DPH, ceny s DPH nebo bez a prodej do EU.',
            'keywords' => 'dph plátce oss reverse charge vies',
        ],
        'tax_rates' => [
            'description' => 'Sazby DPH pro jednotlivé země.',
            'keywords' => 'sazba dph procento země',
        ],
    ],
];
