<?php

return [
    'title' => 'Účtovné exporty',
    'help' => 'XML pre import do účtovného programu. Pred prvým importom si výsledok overte na kópii účtovnej agendy.',
    'format' => 'Formát',
    'documents' => 'Doklady',
    'invoices' => 'Faktúry',
    'credit_notes' => 'Dobropisy',
    'orders' => 'Objednávky',
    'from' => 'Od',
    'to' => 'Do',
    'download' => 'Stiahnuť XML',
    'recent' => 'Naposledy stiahnuté',
    'empty' => 'Za zvolené obdobie nie sú žiadne doklady.',
    'subheading_short' => 'XML pre Pohodu alebo Money S3',
    'subheading' => 'XML pre import faktúr a dobropisov do účtovného programu.',
    'export' => 'Export',
    'total' => 'Spolu',
    'summary_title' => 'Za :period',
    'summary_count' => '{0} Za obdobie nie sú žiadne doklady.|{1} :count doklad sa uloží do jedného súboru XML.|[2,4] :count doklady sa uložia do jedného súboru XML.|[5,*] :count dokladov sa uloží do jedného súboru XML.',
    'verify_note' => 'Pred prvým importom si výsledok overte na kópii účtovnej agendy.',
    'formats' => [
        'pohoda' => ['name' => 'Pohoda', 'description' => 'Stormware · XML dataPack'],
        'money_s3' => ['name' => 'Money S3', 'description' => 'Solitea · XML'],
    ],
];
