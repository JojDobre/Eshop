<?php

return [
    'confirmation' => [
        'label' => 'Confirmarea comenzii (client)',
        'subject' => 'Confirmarea comenzii nr. {order_number}',
        'body' => '# Vă mulțumim pentru comandă

Bună ziua, {customer_name},

am primit comanda dvs. nr. **{order_number}**. Vă vom ține la curent cu pașii următori.

{order_items}

{payment_details}

{shipping_details}

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Comandă nouă (comerciant)',
        'subject' => 'Comandă nouă nr. {order_number}',
        'body' => '# Comandă nouă nr. {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – total **{order_total}**.

{order_items}

Livrare: {shipping_method}, plată: {payment_method}.

{customer_note}

[Deschide în administrare]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Comanda este în procesare',
        'subject' => 'Comanda nr. {order_number} este în procesare',
        'body' => 'Bună ziua, {customer_name},

am început procesarea comenzii dvs. nr. **{order_number}**.

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Comanda este gata de ridicare',
        'subject' => 'Comanda nr. {order_number} este gata de ridicare',
        'body' => 'Bună ziua, {customer_name},

comanda dvs. nr. **{order_number}** este gata de ridicare.

{shipping_details}

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Comanda a fost expediată',
        'subject' => 'Comanda nr. {order_number} a fost expediată',
        'body' => 'Bună ziua, {customer_name},

comanda dvs. nr. **{order_number}** a fost predată curierului.

{shipping_details}

{tracking}

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Comanda este finalizată',
        'subject' => 'Comanda nr. {order_number} este finalizată',
        'body' => 'Bună ziua, {customer_name},

comanda dvs. nr. **{order_number}** este finalizată. Vă mulțumim pentru cumpărături.

Cu stimă\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Comanda a fost anulată',
        'subject' => 'Comanda nr. {order_number} a fost anulată',
        'body' => 'Bună ziua, {customer_name},

comanda dvs. nr. **{order_number}** a fost anulată. Dacă aveți întrebări, răspundeți la acest e-mail.

Cu stimă\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Linkuri de descărcare',
        'subject' => 'Fișiere pentru comanda nr. {order_number}',
        'body' => 'Bună ziua, {customer_name},

vă mulțumim pentru cumpărare. Descărcați fișierele aici:

{download_links}

Linkurile sunt și pe pagina comenzii: {order_url}

Cu stimă\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Memento de plată',
        'subject' => 'Memento de plată pentru comanda nr. {order_number}',
        'body' => 'Bună ziua, {customer_name},

nu am primit încă plata pentru comanda nr. {order_number} în valoare de {order_total}. Dacă ați plătit deja, vă mulțumim și vă rugăm să ignorați acest e-mail – plata poate sosi cu o zi întârziere.

{payment_details}

{cancel_notice}

Comanda dvs.: {order_url}

Cu stimă\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Voucher cadou',
        'subject' => 'Voucherul dvs. cadou – {shop_name}',
        'body' => 'Bună ziua, {customer_name},

vă mulțumim că ați cumpărat un voucher cadou. Iată codul:

{voucher_codes}

Introduceți codul în coș pe {shop_url}. Voucherul poate fi folosit în mai multe comenzi.

Cu stimă\\
{shop_name}',
    ],
];
