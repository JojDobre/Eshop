<?php

return [
    'title' => 'Účetní exporty',
    'help' => 'XML pro import do účetního programu. Před prvním importem si výsledek ověřte na kopii účetní agendy.',
    'format' => 'Formát',
    'documents' => 'Doklady',
    'invoices' => 'Faktury',
    'credit_notes' => 'Dobropisy',
    'orders' => 'Objednávky',
    'from' => 'Od',
    'to' => 'Do',
    'download' => 'Stáhnout XML',
    'recent' => 'Naposledy stažené',
    'empty' => 'Za zvolené období nejsou žádné doklady.',
    'subheading_short' => 'XML pro Pohodu nebo Money S3',
    'subheading' => 'XML pro import faktur a dobropisů do účetního programu.',
    'export' => 'Export',
    'total' => 'Celkem',
    'summary_title' => 'Za :period',
    'summary_count' => '{0} Za období nejsou žádné doklady.|{1} :count doklad se uloží do jednoho souboru XML.|[2,4] :count doklady se uloží do jednoho souboru XML.|[5,*] :count dokladů se uloží do jednoho souboru XML.',
    'verify_note' => 'Před prvním importem si výsledek ověřte na kopii účetní agendy.',
    'formats' => [
        'pohoda' => ['name' => 'Pohoda', 'description' => 'Stormware · XML dataPack'],
        'money_s3' => ['name' => 'Money S3', 'description' => 'Solitea · XML'],
    ],
];
