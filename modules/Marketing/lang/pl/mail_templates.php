<?php

return [
    'newsletter_confirm' => [
        'label' => 'Potwierdzenie newslettera',
        'subject' => 'Potwierdź subskrypcję – {shop_name}',
        'body' => 'Dzień dobry,

dziękujemy za zainteresowanie nowościami {shop_name}. Potwierdź subskrypcję, klikając w link:

{confirm_url}

Jeśli to nie Ty się zapisałeś, zignoruj tę wiadomość.

Pozdrawiamy\\
{shop_name}',
    ],
    'abandoned_cart' => [
        'label' => 'Porzucony koszyk',
        'subject' => 'Czy czegoś nie zapomniałeś w koszyku?',
        'body' => 'Dzień dobry,

w koszyku wciąż czekają te produkty:

{cart_items}

Dokończ zamówienie tutaj: {cart_url}

Pozdrawiamy\\
{shop_name}',
    ],
];
