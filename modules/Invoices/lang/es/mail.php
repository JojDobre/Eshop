<?php

return [
    'proforma' => [
        'label' => 'Factura proforma del pedido',
        'subject' => 'Factura proforma n.º {document_number}',
        'body' => 'Hola, {customer_name}:

adjuntamos la factura proforma del pedido n.º **{order_number}**.

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Factura tras el pago',
        'subject' => 'Factura n.º {document_number}',
        'body' => 'Hola, {customer_name}:

gracias por tu pago. Adjuntamos la factura del pedido n.º **{order_number}**.

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Factura rectificativa',
        'subject' => 'Factura rectificativa n.º {document_number}',
        'body' => 'Hola, {customer_name}:

adjuntamos la factura rectificativa del pedido n.º **{order_number}**.

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
];
