<?php

return [
    'welcome' => [
        'label' => 'Dobrodošlica (po registraciji)',
        'subject' => 'Dobrodošli v {shop_name}',
        'body' => 'Pozdravljeni, {customer_name},

hvala za registracijo. V računu vidite svoja naročila, naslov pa se bo naslednjič izpolnil samodejno.

[Moj račun]({account_url})

Lep pozdrav\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Ponastavitev gesla',
        'subject' => 'Novo geslo za {shop_name}',
        'body' => 'Pozdravljeni, {customer_name},

zahtevali ste novo geslo. Nastavite ga prek te povezave (velja 60 minut):

[Nastavi novo geslo]({reset_url})

Če novega gesla niste zahtevali, prezrite to sporočilo.

Lep pozdrav\\
{shop_name}',
    ],
];
