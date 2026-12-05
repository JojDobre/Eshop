<?php

return [
    'confirmation' => [
        'label' => 'Potwierdzenie rezerwacji',
        'subject' => 'Rezerwacja {booking_number}: {booking_title}',
        'body' => 'Dzień dobry {customer_name},

dziękujemy za rezerwację.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Szczegóły, dodanie do kalendarza i anulowanie:\\
{booking_url}

Pozdrawiamy\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Przypomnienie o rezerwacji',
        'subject' => 'Przypomnienie: {booking_title} {booking_date}',
        'body' => 'Dzień dobry {customer_name},

przypominamy o Twojej rezerwacji:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Jeśli nie możesz przyjść, anuluj ją: {booking_url}

Pozdrawiamy\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Anulowanie rezerwacji',
        'subject' => 'Rezerwacja {booking_number} została anulowana',
        'body' => 'Dzień dobry {customer_name},

rezerwacja **{booking_title}** ({booking_date}) została anulowana.

Pozdrawiamy\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Powiadomienie o rezerwacji dla sklepu',
        'subject' => 'Rezerwacja {booking_number}: {booking_status}',
        'body' => 'Rezerwacja {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Klient: {customer_name}

{amount_due}',
    ],
];
