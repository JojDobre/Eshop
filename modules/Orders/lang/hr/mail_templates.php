<?php

return [
    'confirmation' => [
        'label' => 'Potvrda narudžbe (kupac)',
        'subject' => 'Potvrda narudžbe br. {order_number}',
        'body' => '# Hvala na narudžbi

Poštovani {customer_name},

primili smo vašu narudžbu br. **{order_number}**. O sljedećim koracima obavijestit ćemo vas.

{order_items}

{payment_details}

{shipping_details}

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nova narudžba (trgovac)',
        'subject' => 'Nova narudžba br. {order_number}',
        'body' => '# Nova narudžba br. {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – ukupno **{order_total}**.

{order_items}

Dostava: {shipping_method}, plaćanje: {payment_method}.

{customer_note}

[Otvori u administraciji]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Narudžba je u obradi',
        'subject' => 'Narudžba br. {order_number} je u obradi',
        'body' => 'Poštovani {customer_name},

započeli smo s obradom vaše narudžbe br. **{order_number}**.

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Narudžba je spremna za preuzimanje',
        'subject' => 'Narudžba br. {order_number} spremna je za preuzimanje',
        'body' => 'Poštovani {customer_name},

vaša narudžba br. **{order_number}** spremna je za preuzimanje.

{shipping_details}

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Narudžba je poslana',
        'subject' => 'Narudžba br. {order_number} je poslana',
        'body' => 'Poštovani {customer_name},

vaša narudžba br. **{order_number}** predana je dostavnoj službi.

{shipping_details}

{tracking}

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Narudžba je završena',
        'subject' => 'Narudžba br. {order_number} je završena',
        'body' => 'Poštovani {customer_name},

vaša narudžba br. **{order_number}** je završena. Hvala na kupnji.

Srdačan pozdrav\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Narudžba je otkazana',
        'subject' => 'Narudžba br. {order_number} je otkazana',
        'body' => 'Poštovani {customer_name},

vaša narudžba br. **{order_number}** je otkazana. Ako imate pitanja, odgovorite na ovu poruku.

Srdačan pozdrav\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Poveznice za preuzimanje',
        'subject' => 'Datoteke za narudžbu br. {order_number}',
        'body' => 'Poštovani {customer_name},

hvala na kupnji. Datoteke preuzmite ovdje:

{download_links}

Poveznice su i na stranici narudžbe: {order_url}

Srdačan pozdrav\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Podsjetnik na plaćanje',
        'subject' => 'Podsjetnik na plaćanje narudžbe br. {order_number}',
        'body' => 'Poštovani {customer_name},

još nismo primili uplatu za narudžbu br. {order_number} u iznosu od {order_total}. Ako ste već platili, hvala, i zanemarite ovu poruku – uplata može stići dan kasnije.

{payment_details}

{cancel_notice}

Vaša narudžba: {order_url}

Srdačan pozdrav\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Poklon-bon',
        'subject' => 'Vaš poklon-bon – {shop_name}',
        'body' => 'Poštovani {customer_name},

hvala na kupnji poklon-bona. Evo koda:

{voucher_codes}

Kod upišite u košarici na {shop_url}. Bon se može koristiti u više narudžbi.

Srdačan pozdrav\\
{shop_name}',
    ],
];
