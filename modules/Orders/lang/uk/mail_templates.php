<?php

return [
    'confirmation' => [
        'label' => 'Підтвердження замовлення (покупець)',
        'subject' => 'Підтвердження замовлення № {order_number}',
        'body' => '# Дякуємо за замовлення

Вітаємо, {customer_name}!

Ми отримали ваше замовлення № **{order_number}**. Про подальші кроки повідомимо.

{order_items}

{payment_details}

{shipping_details}

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Нове замовлення (продавець)',
        'subject' => 'Нове замовлення № {order_number}',
        'body' => '# Нове замовлення № {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – разом **{order_total}**.

{order_items}

Доставка: {shipping_method}, оплата: {payment_method}.

{customer_note}

[Відкрити в адміністрації]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Замовлення в обробці',
        'subject' => 'Замовлення № {order_number} в обробці',
        'body' => 'Вітаємо, {customer_name}!

Ми почали обробляти ваше замовлення № **{order_number}**.

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Замовлення готове до видачі',
        'subject' => 'Замовлення № {order_number} готове до видачі',
        'body' => 'Вітаємо, {customer_name}!

Ваше замовлення № **{order_number}** готове до видачі.

{shipping_details}

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Замовлення відправлено',
        'subject' => 'Замовлення № {order_number} відправлено',
        'body' => 'Вітаємо, {customer_name}!

Ваше замовлення № **{order_number}** передано на доставку.

{shipping_details}

{tracking}

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Замовлення виконано',
        'subject' => 'Замовлення № {order_number} виконано',
        'body' => 'Вітаємо, {customer_name}!

Ваше замовлення № **{order_number}** виконано. Дякуємо за покупку.

З повагою\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Замовлення скасовано',
        'subject' => 'Замовлення № {order_number} скасовано',
        'body' => 'Вітаємо, {customer_name}!

Ваше замовлення № **{order_number}** скасовано. Якщо маєте запитання, дайте відповідь на цей лист.

З повагою\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Посилання для завантаження',
        'subject' => 'Файли до замовлення № {order_number}',
        'body' => 'Вітаємо, {customer_name}!

Дякуємо за покупку. Файли можна завантажити тут:

{download_links}

Посилання є й на сторінці замовлення: {order_url}

З повагою\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Нагадування про оплату',
        'subject' => 'Нагадування про оплату замовлення № {order_number}',
        'body' => 'Вітаємо, {customer_name}!

Ми ще не отримали оплату замовлення № {order_number} на суму {order_total}. Якщо ви вже сплатили, дякуємо – проігноруйте цей лист, платіж може надійти на день пізніше.

{payment_details}

{cancel_notice}

Ваше замовлення: {order_url}

З повагою\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Подарунковий сертифікат',
        'subject' => 'Ваш подарунковий сертифікат – {shop_name}',
        'body' => 'Вітаємо, {customer_name}!

Дякуємо за покупку подарункового сертифіката. Ось код:

{voucher_codes}

Код вводиться в кошику на {shop_url}. Сертифікат можна використати в кількох замовленнях.

З повагою\\
{shop_name}',
    ],
];
