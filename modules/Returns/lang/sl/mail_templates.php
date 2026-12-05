<?php

return [
    'received' => [
        'label' => 'Prejet odstop ali reklamacija (kupec)',
        'subject' => '{request_type} št. {request_number} – potrditev',
        'body' => 'Pozdravljeni, {customer_name},

potrjujemo prejem vaše zahteve (**{request_type}**) št. **{request_number}** za naročilo št. {order_number}.

Postavke: {request_items}

Rešili jo bomo najpozneje do **{deadline}**. Blago pošljite na naslov trgovine, razen če je dogovorjeno drugače.

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nov odstop ali reklamacija (trgovec)',
        'subject' => '{request_type} št. {request_number} za naročilo {order_number}',
        'body' => '# {request_type} št. {request_number}

Naročilo št. {order_number}, kupec {customer_name}.

Postavke: {request_items}

{reason}

Rok: **{deadline}**

[Odpri v administraciji]({admin_url})',
    ],
    'status' => [
        'label' => 'Sprememba stanja odstopa ali reklamacije',
        'subject' => '{request_type} št. {request_number}: {request_status}',
        'body' => 'Pozdravljeni, {customer_name},

stanje vaše zahteve (**{request_type}**) št. {request_number} se je spremenilo v **{request_status}**.

{resolution}

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Opozorilo na rok reklamacije',
        'subject' => 'Bližajo se roki zahtev',
        'body' => 'Za te zahteve se bliža zakonski rok:

{requests}

Rešite jih v administraciji: {admin_url}',
    ],
];
