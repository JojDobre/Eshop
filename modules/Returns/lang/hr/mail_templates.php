<?php

return [
    'received' => [
        'label' => 'Zaprimljen raskid ili reklamacija (kupac)',
        'subject' => '{request_type} br. {request_number} – potvrda',
        'body' => 'Poštovani {customer_name},

potvrđujemo primitak vašeg zahtjeva (**{request_type}**) br. **{request_number}** za narudžbu br. {order_number}.

Stavke: {request_items}

Riješit ćemo ga najkasnije do **{deadline}**. Robu pošaljite na adresu trgovine, ako nije drukčije dogovoreno.

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Novi raskid ili reklamacija (trgovac)',
        'subject' => '{request_type} br. {request_number} za narudžbu {order_number}',
        'body' => '# {request_type} br. {request_number}

Narudžba br. {order_number}, kupac {customer_name}.

Stavke: {request_items}

{reason}

Rok: **{deadline}**

[Otvori u administraciji]({admin_url})',
    ],
    'status' => [
        'label' => 'Promjena statusa raskida ili reklamacije',
        'subject' => '{request_type} br. {request_number}: {request_status}',
        'body' => 'Poštovani {customer_name},

status vašeg zahtjeva (**{request_type}**) br. {request_number} promijenjen je u **{request_status}**.

{resolution}

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Upozorenje na rok reklamacije',
        'subject' => 'Bliže se rokovi zahtjeva',
        'body' => 'Za ove se zahtjeve bliži zakonski rok:

{requests}

Riješite ih u administraciji: {admin_url}',
    ],
];
