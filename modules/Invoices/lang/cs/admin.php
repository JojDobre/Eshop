<?php

return [
    'label' => 'Doklad',
    'plural' => 'Doklady',
    'number' => 'Číslo',
    'type' => 'Typ',
    'issued_at' => 'Vystaven',
    'customer' => 'Odběratel',
    'total' => 'Částka',
    'sent_at' => 'Odeslán',
    'order' => 'Objednávka',
    'download' => 'Stáhnout PDF',
    'send' => 'Poslat zákazníkovi',
    'sent' => 'Doklad byl odeslán na :email.',
    'send_failed' => 'Doklad se nepodařilo odeslat',
    'issue' => 'Vystavit: :type',
    'issued' => 'Doklad byl vystaven.',
    'issue_credit_note' => 'Vystavit dobropis',
    'credit_note_help' => 'Vystaví se dobropis na celou částku faktury. Faktura se nezmění.',
    'this_month' => 'Tento měsíc',
    'settings' => [
        'title' => 'Doklady',
        'section_numbering' => 'Číselné řady',
        'section_numbering_help' => 'Číslo dokladu = předpona + rok + pořadové číslo, např. 202600001 nebo ZF202600001.',
        'invoice_prefix' => 'Předpona faktur',
        'proforma_prefix' => 'Předpona zálohových faktur',
        'credit_note_prefix' => 'Předpona dobropisů',
        'section_automation' => 'Vystavování',
        'issue_proforma' => 'Při platbě převodem přiložit k potvrzení objednávky zálohovou fakturu',
        'issue_invoice_when_paid' => 'Po zaplacení objednávky vystavit fakturu a poslat ji zákazníkovi',
        'due_days' => 'Splatnost (dny)',
        'footer' => 'Text v patičce dokladů',
        'footer_help' => 'Např. poděkování nebo informace o zápisu v rejstříku.',
    ],

    'settings_tiles' => [
        'invoices' => [
            'description' => 'Číslování faktur, splatnost a kdy se faktura vystaví.',
            'keywords' => 'faktura číslování splatnost zálohová dobropis',
        ],
    ],
];
