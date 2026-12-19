<?php

return [
    'navigation' => 'Platby',
    'label' => 'Spôsob platby',
    'plural' => 'Spôsoby platby',
    'name' => 'Názov',
    'type' => 'Typ',
    'types' => [
        'bank_transfer' => 'Bankový prevod',
        'cash_on_delivery' => 'Dobierka',
        'cash' => 'Platba pri osobnom odbere',
        'card' => 'Platba kartou online',
    ],
    'description' => 'Popis',
    'description_help' => 'Zobrazí sa zákazníkovi pri výbere platby.',
    'instructions' => 'Pokyny po objednávke',
    'instructions_help' => 'Nepovinné. Zobrazia sa po odoslaní objednávky a v potvrdzujúcom e-maile.',
    'fee' => 'Poplatok',
    'position' => 'Poradie',
    'shipping_methods' => 'Povolená doprava',
    'shipping_methods_help' => 'Ak nevyberiete nič, platba je dostupná pri každej doprave.',
    'all_shipping' => 'Všetky',
    'is_active' => 'Aktívna',

    'settings_tiles' => [
        'payments' => [
            'description' => 'Spôsoby platby: prevod, dobierka, karta, poplatky.',
            'keywords' => 'platba prevod dobierka karta poplatok qr iban',
        ],
    ],

    'setup_step' => [
        'label' => 'Zapnite aspoň jednu platbu',
        'help' => 'Prevod na účet, dobierku alebo platbu kartou.',
    ],
    'summary' => '{0} Žiadny spôsob platby|{1} :count spôsob · poradie zmeníte potiahnutím|[2,4] :count spôsoby · poradie zmeníte potiahnutím|[5,*] :count spôsobov · poradie zmeníte potiahnutím',
    'name_and_shipping' => 'Spôsob platby a povolená doprava',
    'free' => 'zadarmo',
];
