<?php

return [
    'confirmation' => [
        'label' => 'Conferma prenotazione',
        'subject' => 'Prenotazione {booking_number}: {booking_title}',
        'body' => 'Gentile {customer_name},

grazie per la prenotazione.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Dettagli, aggiunta al calendario e annullamento:\\
{booking_url}

Cordiali saluti\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Promemoria prenotazione',
        'subject' => 'Promemoria: {booking_title} {booking_date}',
        'body' => 'Gentile {customer_name},

ti ricordiamo la tua prenotazione:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Se non puoi venire, annullala: {booking_url}

Cordiali saluti\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Annullamento prenotazione',
        'subject' => 'La prenotazione {booking_number} è stata annullata',
        'body' => 'Gentile {customer_name},

la prenotazione **{booking_title}** ({booking_date}) è stata annullata.

Cordiali saluti\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Notifica di prenotazione per il negozio',
        'subject' => 'Prenotazione {booking_number}: {booking_status}',
        'body' => 'Prenotazione {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Cliente: {customer_name}

{amount_due}',
    ],
];
