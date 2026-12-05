<?php

return [
    'types' => [
        'withdrawal' => 'Elállás a szerződéstől',
        'complaint' => 'Reklamáció',
    ],
    'statuses' => [
        'new' => 'Új',
        'in_progress' => 'Folyamatban',
        'accepted' => 'Elfogadva',
        'rejected' => 'Elutasítva',
        'completed' => 'Lezárva',
    ],
    'resolutions' => [
        'repair' => 'Javítás',
        'replacement' => 'Csere',
        'refund' => 'Visszatérítés',
        'discount' => 'Árengedmény',
    ],
    'no_items' => 'Válasszon legalább egy tételt.',
    'submitted' => 'Megkaptuk a(z) :number számú kérelmét (:type). A visszaigazolást elküldtük ide: :email.',
    'lookup_title' => 'Visszaküldés és reklamáció',
    'lookup_intro' => 'Adja meg a rendelés számát és a rendeléskor megadott e-mail címet. Az űrlap vásárlói fiók nélkül is működik.',
    'lookup_number' => 'Rendelés száma',
    'lookup_email' => 'A rendelés e-mail címe',
    'lookup_submit' => 'Tovább',
    'lookup_not_found' => 'Nem találtunk rendelést ezzel a számmal és e-mail címmel.',
    'adr' => 'Ha nem elégedett az eredménnyel, alternatív vitarendezési szervhez fordulhat – Szlovákiában a Szlovák Kereskedelmi Felügyelethez (www.soi.sk), Csehországban a Cseh Kereskedelmi Felügyelethez (adr.coi.cz).',
];
