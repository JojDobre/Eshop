<?php

return [
    'proforma' => [
        'label' => 'Predračun za narudžbu',
        'subject' => 'Predračun br. {document_number}',
        'body' => 'Poštovani {customer_name},

u privitku vam šaljemo predračun za narudžbu br. **{order_number}**.

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Račun nakon plaćanja',
        'subject' => 'Račun br. {document_number}',
        'body' => 'Poštovani {customer_name},

hvala na uplati. U privitku vam šaljemo račun za narudžbu br. **{order_number}**.

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Odobrenje',
        'subject' => 'Odobrenje br. {document_number}',
        'body' => 'Poštovani {customer_name},

u privitku vam šaljemo odobrenje za narudžbu br. **{order_number}**.

[Pogledaj narudžbu]({order_url})

Srdačan pozdrav\\
{shop_name}',
    ],
];
