<?php

return [
    'proforma' => [
        'label' => 'Predračun za naročilo',
        'subject' => 'Predračun št. {document_number}',
        'body' => 'Pozdravljeni, {customer_name},

v prilogi vam pošiljamo predračun za naročilo št. **{order_number}**.

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Račun po plačilu',
        'subject' => 'Račun št. {document_number}',
        'body' => 'Pozdravljeni, {customer_name},

hvala za plačilo. V prilogi vam pošiljamo račun za naročilo št. **{order_number}**.

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Dobropis',
        'subject' => 'Dobropis št. {document_number}',
        'body' => 'Pozdravljeni, {customer_name},

v prilogi vam pošiljamo dobropis za naročilo št. **{order_number}**.

[Oglej si naročilo]({order_url})

Lep pozdrav\\
{shop_name}',
    ],
];
