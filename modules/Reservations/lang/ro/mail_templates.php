<?php

return [
    'confirmation' => [
        'label' => 'Confirmarea rezervării',
        'subject' => 'Rezervarea {booking_number}: {booking_title}',
        'body' => 'Bună ziua, {customer_name},

vă mulțumim pentru rezervare.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Detalii, adăugare în calendar și anulare:\\
{booking_url}

Cu stimă\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Memento rezervare',
        'subject' => 'Memento: {booking_title} {booking_date}',
        'body' => 'Bună ziua, {customer_name},

vă reamintim rezervarea dvs.:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Dacă nu puteți veni, vă rugăm să o anulați: {booking_url}

Cu stimă\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Anularea rezervării',
        'subject' => 'Rezervarea {booking_number} a fost anulată',
        'body' => 'Bună ziua, {customer_name},

rezervarea **{booking_title}** ({booking_date}) a fost anulată.

Cu stimă\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Notificare rezervare pentru magazin',
        'subject' => 'Rezervarea {booking_number}: {booking_status}',
        'body' => 'Rezervarea {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Client: {customer_name}

{amount_due}',
    ],
];
