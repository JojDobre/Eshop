<?php

return [
    'label' => 'Doklad',
    'plural' => 'Doklady',
    'number' => 'Číslo',
    'type' => 'Typ',
    'issued_at' => 'Vystavený',
    'customer' => 'Odberateľ',
    'total' => 'Suma',
    'sent_at' => 'Odoslaný',
    'order' => 'Objednávka',
    'download' => 'Stiahnuť PDF',
    'send' => 'Poslať zákazníkovi',
    'sent' => 'Doklad bol odoslaný na :email.',
    'send_failed' => 'Doklad sa nepodarilo odoslať',
    'issue' => 'Vystaviť: :type',
    'issued' => 'Doklad bol vystavený.',
    'issue_credit_note' => 'Vystaviť dobropis',
    'credit_note_help' => 'Vystaví sa dobropis na celú sumu faktúry. Faktúra sa nezmení.',
    'this_month' => 'Tento mesiac',
    'settings' => [
        'title' => 'Doklady',
        'section_numbering' => 'Číselné rady',
        'section_numbering_help' => 'Číslo dokladu = predpona + rok + poradové číslo, napr. 202600001 alebo ZF202600001.',
        'invoice_prefix' => 'Predpona faktúr',
        'proforma_prefix' => 'Predpona zálohových faktúr',
        'credit_note_prefix' => 'Predpona dobropisov',
        'section_automation' => 'Vystavovanie',
        'issue_proforma' => 'Pri platbe prevodom priložiť k potvrdeniu objednávky zálohovú faktúru',
        'issue_invoice_when_paid' => 'Po zaplatení objednávky vystaviť faktúru a poslať ju zákazníkovi',
        'due_days' => 'Splatnosť (dni)',
        'footer' => 'Text v päte dokladov',
        'footer_help' => 'Napr. poďakovanie alebo informácia o zápise v registri.',
    ],

    'settings_tiles' => [
        'invoices' => [
            'description' => 'Číslovanie faktúr, splatnosť a kedy sa faktúra vystaví.',
            'keywords' => 'faktúra číslovanie splatnosť zálohová dobropis',
        ],
    ],
];
