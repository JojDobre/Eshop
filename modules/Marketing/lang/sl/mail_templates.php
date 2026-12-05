<?php

return [
    'newsletter_confirm' => [
        'label' => 'Potrditev e-novic',
        'subject' => 'Potrdite naročnino – {shop_name}',
        'body' => 'Pozdravljeni,

hvala za zanimanje za novice trgovine {shop_name}. Naročnino potrdite s klikom na povezavo:

{confirm_url}

Če se niste naročili, prezrite to sporočilo.

Lep pozdrav\\
{shop_name}',
    ],
    'abandoned_cart' => [
        'label' => 'Zapuščena košarica',
        'subject' => 'Ste kaj pozabili v košarici?',
        'body' => 'Pozdravljeni,

ti izdelki so še vedno v vaši košarici:

{cart_items}

Naročilo dokončajte tukaj: {cart_url}

Lep pozdrav\\
{shop_name}',
    ],
];
