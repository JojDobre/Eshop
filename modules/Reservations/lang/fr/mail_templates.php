<?php

return [
    'confirmation' => [
        'label' => 'Confirmation de réservation',
        'subject' => 'Réservation {booking_number} : {booking_title}',
        'body' => 'Bonjour {customer_name},

merci pour votre réservation.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Détails, ajout au calendrier et annulation :\\
{booking_url}

Cordialement\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Rappel de réservation',
        'subject' => 'Rappel : {booking_title} {booking_date}',
        'body' => 'Bonjour {customer_name},

nous vous rappelons votre réservation :

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Si vous ne pouvez pas venir, merci de l\'annuler : {booking_url}

Cordialement\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Annulation de réservation',
        'subject' => 'La réservation {booking_number} a été annulée',
        'body' => 'Bonjour {customer_name},

la réservation **{booking_title}** ({booking_date}) a été annulée.

Cordialement\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Notification de réservation pour la boutique',
        'subject' => 'Réservation {booking_number} : {booking_status}',
        'body' => 'Réservation {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Client : {customer_name}

{amount_due}',
    ],
];
