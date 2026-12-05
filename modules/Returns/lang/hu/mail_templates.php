<?php

return [
    'received' => [
        'label' => 'Elállás vagy reklamáció beérkezett (vásárló)',
        'subject' => '{request_type} sz. {request_number} – visszaigazolás',
        'body' => 'Kedves {customer_name}!

Visszaigazoljuk, hogy megkaptuk a(z) **{request_number}** számú kérelmét (**{request_type}**) a(z) {order_number} számú rendeléshez.

Tételek: {request_items}

Legkésőbb **{deadline}** napjáig intézzük. Kérjük, küldje az árut a webáruház címére, ha másként nem egyeztünk meg.

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Új elállás vagy reklamáció (kereskedő)',
        'subject' => '{request_type} sz. {request_number} a(z) {order_number} rendeléshez',
        'body' => '# {request_type} sz. {request_number}

Rendelés sz. {order_number}, vásárló {customer_name}.

Tételek: {request_items}

{reason}

Határidő: **{deadline}**

[Megnyitás az adminisztrációban]({admin_url})',
    ],
    'status' => [
        'label' => 'Elállás vagy reklamáció állapotváltozása',
        'subject' => '{request_type} sz. {request_number}: {request_status}',
        'body' => 'Kedves {customer_name}!

A(z) {request_number} számú kérelme (**{request_type}**) állapota erre változott: **{request_status}**.

{resolution}

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Figyelmeztetés a reklamációs határidőre',
        'subject' => 'Közelednek a kérelmek határidői',
        'body' => 'Ezeknél a kérelmeknél közeledik a törvényes határidő:

{requests}

Intézze el őket az adminisztrációban: {admin_url}',
    ],
];
