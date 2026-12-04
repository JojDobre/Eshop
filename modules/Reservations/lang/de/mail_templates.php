<?php

return [
    'confirmation' => [
        'label' => 'Buchungsbestätigung',
        'subject' => 'Buchung {booking_number}: {booking_title}',
        'body' => 'Guten Tag {customer_name},

vielen Dank für Ihre Buchung.

**{booking_title}**\\
{booking_date}\\
{booking_resource}

{amount_due}

Details, Kalendereintrag und Stornierung:\\
{booking_url}

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'reminder' => [
        'label' => 'Buchungserinnerung',
        'subject' => 'Erinnerung: {booking_title} {booking_date}',
        'body' => 'Guten Tag {customer_name},

wir erinnern Sie an Ihre Buchung:

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Wenn Sie nicht kommen können, stornieren Sie sie bitte: {booking_url}

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'cancelled' => [
        'label' => 'Stornierung der Buchung',
        'subject' => 'Buchung {booking_number} wurde storniert',
        'body' => 'Guten Tag {customer_name},

die Buchung **{booking_title}** ({booking_date}) wurde storniert.

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Buchungsbenachrichtigung für den Shop',
        'subject' => 'Buchung {booking_number}: {booking_status}',
        'body' => 'Buchung {booking_number} – {booking_status}

**{booking_title}**\\
{booking_date}\\
{booking_resource}

Kunde: {customer_name}

{amount_due}',
    ],
];
