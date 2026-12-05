<?php

return [
    'proforma' => [
        'label' => 'Factură proformă pentru comandă',
        'subject' => 'Factură proformă nr. {document_number}',
        'body' => 'Bună ziua, {customer_name},

vă trimitem atașat factura proformă pentru comanda nr. **{order_number}**.

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Factură după plată',
        'subject' => 'Factură nr. {document_number}',
        'body' => 'Bună ziua, {customer_name},

vă mulțumim pentru plată. Vă trimitem atașat factura pentru comanda nr. **{order_number}**.

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Factură de stornare',
        'subject' => 'Factură de stornare nr. {document_number}',
        'body' => 'Bună ziua, {customer_name},

vă trimitem atașat factura de stornare pentru comanda nr. **{order_number}**.

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
];
