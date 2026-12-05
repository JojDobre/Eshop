<?php

return [
    'received' => [
        'label' => 'Повернення або рекламацію отримано (покупець)',
        'subject' => '{request_type} № {request_number} – підтвердження',
        'body' => 'Вітаємо, {customer_name}!

Підтверджуємо отримання вашого запиту (**{request_type}**) № **{request_number}** до замовлення № {order_number}.

Товари: {request_items}

Ми розглянемо його не пізніше **{deadline}**. Надішліть товар на адресу магазину, якщо не домовлено інакше.

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Нове повернення або рекламація (продавець)',
        'subject' => '{request_type} № {request_number} до замовлення {order_number}',
        'body' => '# {request_type} № {request_number}

Замовлення № {order_number}, покупець {customer_name}.

Товари: {request_items}

{reason}

Термін: **{deadline}**

[Відкрити в адміністрації]({admin_url})',
    ],
    'status' => [
        'label' => 'Зміна статусу повернення або рекламації',
        'subject' => '{request_type} № {request_number}: {request_status}',
        'body' => 'Вітаємо, {customer_name}!

Статус вашого запиту (**{request_type}**) № {request_number} змінено на **{request_status}**.

{resolution}

[Переглянути замовлення]({order_url})

З повагою\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Попередження про строк рекламації',
        'subject' => 'Наближаються строки запитів',
        'body' => 'Для цих запитів наближається законний строк:

{requests}

Розгляньте їх в адміністрації: {admin_url}',
    ],
];
