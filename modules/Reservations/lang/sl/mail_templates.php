<?php

return [
    'confirmation' => [
        'label' => 'Potrditev rezervacije',
        'subject' => 'Rezervacija {booking_number}: {booking_title}',
        'body' => 'Pozdravljeni, {customer_name},

hvala za rezervacijo.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Podrobnosti, dodajanje v koledar in preklic:\\
{booking_url}

Lep pozdrav\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Opomnik za rezervacijo',
        'subject' => 'Opomnik: {booking_title} {booking_date}',
        'body' => 'Pozdravljeni, {customer_name},

opominjamo vas na rezervacijo:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Če ne morete priti, jo prekličite: {booking_url}

Lep pozdrav\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Preklic rezervacije',
        'subject' => 'Rezervacija {booking_number} je preklicana',
        'body' => 'Pozdravljeni, {customer_name},

rezervacija **{booking_title}** ({booking_date}) je preklicana.

Lep pozdrav\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Obvestilo o rezervaciji za trgovino',
        'subject' => 'Rezervacija {booking_number}: {booking_status}',
        'body' => 'Rezervacija {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Stranka: {customer_name}

{amount_due}',
    ],
];
