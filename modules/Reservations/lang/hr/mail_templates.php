<?php

return [
    'confirmation' => [
        'label' => 'Potvrda rezervacije',
        'subject' => 'Rezervacija {booking_number}: {booking_title}',
        'body' => 'Poštovani {customer_name},

hvala na rezervaciji.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Detalji, dodavanje u kalendar i otkazivanje:\\
{booking_url}

Srdačan pozdrav\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Podsjetnik na rezervaciju',
        'subject' => 'Podsjetnik: {booking_title} {booking_date}',
        'body' => 'Poštovani {customer_name},

podsjećamo vas na rezervaciju:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Ako ne možete doći, otkažite je: {booking_url}

Srdačan pozdrav\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Otkazivanje rezervacije',
        'subject' => 'Rezervacija {booking_number} je otkazana',
        'body' => 'Poštovani {customer_name},

rezervacija **{booking_title}** ({booking_date}) je otkazana.

Srdačan pozdrav\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Obavijest o rezervaciji za trgovinu',
        'subject' => 'Rezervacija {booking_number}: {booking_status}',
        'body' => 'Rezervacija {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Klijent: {customer_name}

{amount_due}',
    ],
];
