<?php

return [
    'confirmation' => [
        'label' => 'Potrditev naročila (kupec)',
        'subject' => 'Potrditev naročila št. {order_number}',
        'body' => '# Hvala za naročilo

Pozdravljeni, {customer_name},

prejeli smo vaše naročilo št. **{order_number}**. O naslednjih korakih vas bomo obveščali.

{order_items}

{payment_details}

{shipping_details}

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Novo naročilo (trgovec)',
        'subject' => 'Novo naročilo št. {order_number}',
        'body' => '# Novo naročilo št. {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – skupaj **{order_total}**.

{order_items}

Dostava: {shipping_method}, plačilo: {payment_method}.

{customer_note}

[Odpri v administraciji]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Naročilo je v obdelavi',
        'subject' => 'Naročilo št. {order_number} je v obdelavi',
        'body' => 'Pozdravljeni, {customer_name},

začeli smo obdelovati vaše naročilo št. **{order_number}**.

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Naročilo je pripravljeno za prevzem',
        'subject' => 'Naročilo št. {order_number} je pripravljeno za prevzem',
        'body' => 'Pozdravljeni, {customer_name},

vaše naročilo št. **{order_number}** je pripravljeno za prevzem.

{shipping_details}

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Naročilo je odposlano',
        'subject' => 'Naročilo št. {order_number} je odposlano',
        'body' => 'Pozdravljeni, {customer_name},

vaše naročilo št. **{order_number}** smo predali dostavni službi.

{shipping_details}

{tracking}

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Naročilo je zaključeno',
        'subject' => 'Naročilo št. {order_number} je zaključeno',
        'body' => 'Pozdravljeni, {customer_name},

vaše naročilo št. **{order_number}** je zaključeno. Hvala za nakup.

Lep pozdrav\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Naročilo je preklicano',
        'subject' => 'Naročilo št. {order_number} je preklicano',
        'body' => 'Pozdravljeni, {customer_name},

vaše naročilo št. **{order_number}** je preklicano. Če imate vprašanja, odgovorite na to sporočilo.

Lep pozdrav\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Povezave za prenos',
        'subject' => 'Datoteke za naročilo št. {order_number}',
        'body' => 'Pozdravljeni, {customer_name},

hvala za nakup. Datoteke prenesite tukaj:

{download_links}

Povezave najdete tudi na strani naročila: {order_url}

Lep pozdrav\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Opomnik za plačilo',
        'subject' => 'Opomnik za plačilo naročila št. {order_number}',
        'body' => 'Pozdravljeni, {customer_name},

plačila za naročilo št. {order_number} v znesku {order_total} še nismo prejeli. Če ste že plačali, hvala, in prezrite to sporočilo – plačilo lahko prispe dan kasneje.

{payment_details}

{cancel_notice}

Vaše naročilo: {order_url}

Lep pozdrav\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Darilni bon',
        'subject' => 'Vaš darilni bon – {shop_name}',
        'body' => 'Pozdravljeni, {customer_name},

hvala za nakup darilnega bona. Tukaj je koda:

{voucher_codes}

Kodo vnesite v košarici na {shop_url}. Bon lahko porabite v več naročilih.

Lep pozdrav\\
{shop_name}',
    ],
];
