<?php

return [
    'received' => [
        'label' => 'Przyjęcie odstąpienia lub reklamacji (klient)',
        'subject' => '{request_type} nr {request_number} – potwierdzenie',
        'body' => 'Dzień dobry {customer_name},

potwierdzamy otrzymanie zgłoszenia (**{request_type}**) nr **{request_number}** do zamówienia nr {order_number}.

Pozycje: {request_items}

Rozpatrzymy je najpóźniej do **{deadline}**. Towar odeślij na adres sklepu, jeśli nie ustalono inaczej.

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nowe odstąpienie lub reklamacja (sprzedawca)',
        'subject' => '{request_type} nr {request_number} do zamówienia {order_number}',
        'body' => '# {request_type} nr {request_number}

Zamówienie nr {order_number}, klient {customer_name}.

Pozycje: {request_items}

{reason}

Termin: **{deadline}**

[Otwórz w panelu]({admin_url})',
    ],
    'status' => [
        'label' => 'Zmiana statusu odstąpienia lub reklamacji',
        'subject' => '{request_type} nr {request_number}: {request_status}',
        'body' => 'Dzień dobry {customer_name},

status Twojego zgłoszenia (**{request_type}**) nr {request_number} zmienił się na **{request_status}**.

{resolution}

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Ostrzeżenie o terminie reklamacji',
        'subject' => 'Zbliżają się terminy zgłoszeń',
        'body' => 'Dla tych zgłoszeń zbliża się ustawowy termin:

{requests}

Rozpatrz je w panelu: {admin_url}',
    ],
];
