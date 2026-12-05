<?php

return [
    'confirmation' => [
        'label' => 'Confirmación de reserva',
        'subject' => 'Reserva {booking_number}: {booking_title}',
        'body' => 'Hola, {customer_name}:

gracias por tu reserva.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Detalles, añadir al calendario y cancelación:\\
{booking_url}

Un saludo\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Recordatorio de reserva',
        'subject' => 'Recordatorio: {booking_title} {booking_date}',
        'body' => 'Hola, {customer_name}:

te recordamos tu reserva:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Si no puedes venir, cancélala: {booking_url}

Un saludo\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Cancelación de reserva',
        'subject' => 'La reserva {booking_number} se ha cancelado',
        'body' => 'Hola, {customer_name}:

la reserva **{booking_title}** ({booking_date}) se ha cancelado.

Un saludo\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Aviso de reserva para la tienda',
        'subject' => 'Reserva {booking_number}: {booking_status}',
        'body' => 'Reserva {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Cliente: {customer_name}

{amount_due}',
    ],
];
