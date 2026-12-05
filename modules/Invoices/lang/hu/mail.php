<?php

return [
    'proforma' => [
        'label' => 'Díjbekérő a rendeléshez',
        'subject' => 'Díjbekérő sz. {document_number}',
        'body' => 'Kedves {customer_name}!

Mellékelten küldjük a(z) **{order_number}** számú rendelés díjbekérőjét.

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Számla fizetés után',
        'subject' => 'Számla sz. {document_number}',
        'body' => 'Kedves {customer_name}!

Köszönjük a fizetést. Mellékelten küldjük a(z) **{order_number}** számú rendelés számláját.

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Jóváíró számla',
        'subject' => 'Jóváíró számla sz. {document_number}',
        'body' => 'Kedves {customer_name}!

Mellékelten küldjük a(z) **{order_number}** számú rendelés jóváíró számláját.

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
];
