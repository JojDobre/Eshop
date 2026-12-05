<?php

return [
    'confirmation' => [
        'label' => 'Підтвердження бронювання',
        'subject' => 'Бронювання {booking_number}: {booking_title}',
        'body' => 'Вітаємо, {customer_name}!

Дякуємо за бронювання.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Деталі, додавання в календар і скасування:\\
{booking_url}

З повагою\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Нагадування про бронювання',
        'subject' => 'Нагадування: {booking_title} {booking_date}',
        'body' => 'Вітаємо, {customer_name}!

Нагадуємо про ваше бронювання:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Якщо не зможете прийти, скасуйте його: {booking_url}

З повагою\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Скасування бронювання',
        'subject' => 'Бронювання {booking_number} скасовано',
        'body' => 'Вітаємо, {customer_name}!

Бронювання **{booking_title}** ({booking_date}) скасовано.

З повагою\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Сповіщення про бронювання для магазину',
        'subject' => 'Бронювання {booking_number}: {booking_status}',
        'body' => 'Бронювання {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Клієнт: {customer_name}

{amount_due}',
    ],
];
