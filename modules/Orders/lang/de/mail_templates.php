<?php

return [
    'confirmation' => [
        'label' => 'Bestellbestätigung (Kunde)',
        'subject' => 'Bestellbestätigung Nr. {order_number}',
        'body' => '# Vielen Dank für Ihre Bestellung

Guten Tag {customer_name},

wir haben Ihre Bestellung Nr. **{order_number}** erhalten. Über die weiteren Schritte halten wir Sie auf dem Laufenden.

{order_items}

{payment_details}

{shipping_details}

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Neue Bestellung (Händler)',
        'subject' => 'Neue Bestellung Nr. {order_number}',
        'body' => '# Neue Bestellung Nr. {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – Gesamt **{order_total}**.

{order_items}

Versand: {shipping_method}, Zahlung: {payment_method}.

{customer_note}

[In der Verwaltung öffnen]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Bestellung wird bearbeitet',
        'subject' => 'Bestellung Nr. {order_number} wird bearbeitet',
        'body' => 'Guten Tag {customer_name},

wir haben mit der Bearbeitung Ihrer Bestellung Nr. **{order_number}** begonnen.

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Bestellung ist abholbereit',
        'subject' => 'Bestellung Nr. {order_number} ist abholbereit',
        'body' => 'Guten Tag {customer_name},

Ihre Bestellung Nr. **{order_number}** ist abholbereit.

{shipping_details}

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Bestellung wurde versandt',
        'subject' => 'Bestellung Nr. {order_number} wurde versandt',
        'body' => 'Guten Tag {customer_name},

Ihre Bestellung Nr. **{order_number}** wurde dem Versanddienst übergeben.

{shipping_details}

{tracking}

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Bestellung ist abgeschlossen',
        'subject' => 'Bestellung Nr. {order_number} ist abgeschlossen',
        'body' => 'Guten Tag {customer_name},

Ihre Bestellung Nr. **{order_number}** ist abgeschlossen. Vielen Dank für Ihren Einkauf.

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Bestellung wurde storniert',
        'subject' => 'Bestellung Nr. {order_number} wurde storniert',
        'body' => 'Guten Tag {customer_name},

Ihre Bestellung Nr. **{order_number}** wurde storniert. Bei Fragen antworten Sie einfach auf diese E-Mail.

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Download-Links',
        'subject' => 'Dateien zur Bestellung Nr. {order_number}',
        'body' => 'Guten Tag {customer_name},

vielen Dank für Ihren Einkauf. Hier laden Sie Ihre Dateien herunter:

{download_links}

Die Links finden Sie auch auf der Bestellseite: {order_url}

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Zahlungserinnerung',
        'subject' => 'Zahlungserinnerung zur Bestellung Nr. {order_number}',
        'body' => 'Guten Tag {customer_name},

wir haben die Zahlung für die Bestellung Nr. {order_number} über {order_total} noch nicht erhalten. Falls Sie bereits bezahlt haben, vielen Dank – bitte ignorieren Sie diese E-Mail, die Zahlung kann auch einen Tag später eingehen.

{payment_details}

{cancel_notice}

Ihre Bestellung: {order_url}

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Geschenkgutschein',
        'subject' => 'Ihr Geschenkgutschein – {shop_name}',
        'body' => 'Guten Tag {customer_name},

vielen Dank für den Kauf eines Geschenkgutscheins. Hier ist der Code:

{voucher_codes}

Den Code geben Sie im Warenkorb auf {shop_url} ein. Der Gutschein kann auch in mehreren Bestellungen eingelöst werden.

Mit freundlichen Grüßen\\
{shop_name}',
    ],
];
