<?php

return [
    'proforma' => [
        'label' => 'Faktura proforma do zamówienia',
        'subject' => 'Faktura proforma nr {document_number}',
        'body' => 'Dzień dobry {customer_name},

w załączniku przesyłamy fakturę proforma do zamówienia nr **{order_number}**.

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Faktura po płatności',
        'subject' => 'Faktura nr {document_number}',
        'body' => 'Dzień dobry {customer_name},

dziękujemy za płatność. W załączniku przesyłamy fakturę do zamówienia nr **{order_number}**.

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Faktura korygująca',
        'subject' => 'Faktura korygująca nr {document_number}',
        'body' => 'Dzień dobry {customer_name},

w załączniku przesyłamy fakturę korygującą do zamówienia nr **{order_number}**.

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
];
