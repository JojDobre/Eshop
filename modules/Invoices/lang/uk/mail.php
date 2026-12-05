<?php

return [
    'proforma' => [
        'label' => 'Рахунок-проформа до замовлення',
        'subject' => 'Рахунок-проформа № {document_number}',
        'body' => 'Вітаємо, {customer_name}!

У вкладенні – рахунок-проформа до замовлення № **{order_number}**.

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Рахунок після оплати',
        'subject' => 'Рахунок-фактура № {document_number}',
        'body' => 'Вітаємо, {customer_name}!

Дякуємо за оплату. У вкладенні – рахунок-фактура до замовлення № **{order_number}**.

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Кредит-нота',
        'subject' => 'Кредит-нота № {document_number}',
        'body' => 'Вітаємо, {customer_name}!

У вкладенні – кредит-нота до замовлення № **{order_number}**.

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
];
