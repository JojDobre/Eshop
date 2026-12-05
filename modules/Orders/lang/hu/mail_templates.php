<?php

return [
    'confirmation' => [
        'label' => 'Rendelés visszaigazolása (vásárló)',
        'subject' => 'Rendelés visszaigazolása sz. {order_number}',
        'body' => '# Köszönjük a rendelését

Kedves {customer_name}!

Megkaptuk a(z) **{order_number}** számú rendelését. A további lépésekről tájékoztatjuk.

{order_items}

{payment_details}

{shipping_details}

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Új rendelés (kereskedő)',
        'subject' => 'Új rendelés sz. {order_number}',
        'body' => '# Új rendelés sz. {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – összesen **{order_total}**.

{order_items}

Szállítás: {shipping_method}, fizetés: {payment_method}.

{customer_note}

[Megnyitás az adminisztrációban]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'A rendelés feldolgozás alatt',
        'subject' => 'A(z) {order_number} számú rendelés feldolgozás alatt',
        'body' => 'Kedves {customer_name}!

Megkezdtük a(z) **{order_number}** számú rendelése feldolgozását.

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'A rendelés átvehető',
        'subject' => 'A(z) {order_number} számú rendelés átvehető',
        'body' => 'Kedves {customer_name}!

A(z) **{order_number}** számú rendelése átvehető.

{shipping_details}

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'A rendelést elküldtük',
        'subject' => 'A(z) {order_number} számú rendelést elküldtük',
        'body' => 'Kedves {customer_name}!

A(z) **{order_number}** számú rendelését átadtuk szállításra.

{shipping_details}

{tracking}

[Rendelés megtekintése]({order_url})

Üdvözlettel\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'A rendelés teljesítve',
        'subject' => 'A(z) {order_number} számú rendelés teljesítve',
        'body' => 'Kedves {customer_name}!

A(z) **{order_number}** számú rendelése teljesítve. Köszönjük a vásárlást.

Üdvözlettel\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'A rendelést töröltük',
        'subject' => 'A(z) {order_number} számú rendelést töröltük',
        'body' => 'Kedves {customer_name}!

A(z) **{order_number}** számú rendelését töröltük. Kérdés esetén válaszoljon erre az e-mailre.

Üdvözlettel\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Letöltési linkek',
        'subject' => 'Fájlok a(z) {order_number} számú rendeléshez',
        'body' => 'Kedves {customer_name}!

Köszönjük a vásárlást. A fájlokat itt töltheti le:

{download_links}

A linkeket a rendelés oldalán is megtalálja: {order_url}

Üdvözlettel\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Fizetési emlékeztető',
        'subject' => 'Fizetési emlékeztető a(z) {order_number} számú rendeléshez',
        'body' => 'Kedves {customer_name}!

A(z) {order_number} számú, {order_total} összegű rendelés kifizetése még nem érkezett meg. Ha már fizetett, köszönjük, és kérjük, hagyja figyelmen kívül ezt az e-mailt – az összeg egy nappal később is megérkezhet.

{payment_details}

{cancel_notice}

Az Ön rendelése: {order_url}

Üdvözlettel\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Ajándékutalvány',
        'subject' => 'Az Ön ajándékutalványa – {shop_name}',
        'body' => 'Kedves {customer_name}!

Köszönjük, hogy ajándékutalványt vásárolt. Íme a kód:

{voucher_codes}

A kódot a kosárban adhatja meg itt: {shop_url}. Az utalvány több rendelésnél is felhasználható.

Üdvözlettel\\
{shop_name}',
    ],
];
