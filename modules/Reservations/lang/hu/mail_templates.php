<?php

return [
    'confirmation' => [
        'label' => 'Foglalás visszaigazolása',
        'subject' => 'Foglalás {booking_number}: {booking_title}',
        'body' => 'Kedves {customer_name}!

Köszönjük a foglalást.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Részletek, naptárba mentés és lemondás:\\
{booking_url}

Üdvözlettel\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Foglalási emlékeztető',
        'subject' => 'Emlékeztető: {booking_title} {booking_date}',
        'body' => 'Kedves {customer_name}!

Emlékeztetjük a foglalására:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Ha nem tud eljönni, kérjük, mondja le: {booking_url}

Üdvözlettel\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Foglalás lemondása',
        'subject' => 'A(z) {booking_number} foglalást lemondtuk',
        'body' => 'Kedves {customer_name}!

A(z) **{booking_title}** ({booking_date}) foglalást lemondtuk.

Üdvözlettel\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Foglalási értesítés a webáruháznak',
        'subject' => 'Foglalás {booking_number}: {booking_status}',
        'body' => 'Foglalás {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Ügyfél: {customer_name}

{amount_due}',
    ],
];
