<?php

return [
    'received' => [
        'label' => 'Widerruf oder Reklamation eingegangen (Kunde)',
        'subject' => '{request_type} Nr. {request_number} – Bestätigung',
        'body' => 'Guten Tag {customer_name},

wir bestätigen den Eingang Ihres Antrags (**{request_type}**) Nr. **{request_number}** zur Bestellung Nr. {order_number}.

Artikel: {request_items}

Wir bearbeiten ihn spätestens bis **{deadline}**. Senden Sie die Ware bitte an die Adresse des Shops, sofern nichts anderes vereinbart wurde.

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Neuer Widerruf oder neue Reklamation (Händler)',
        'subject' => '{request_type} Nr. {request_number} zur Bestellung {order_number}',
        'body' => '# {request_type} Nr. {request_number}

Bestellung Nr. {order_number}, Kunde {customer_name}.

Artikel: {request_items}

{reason}

Frist: **{deadline}**

[In der Verwaltung öffnen]({admin_url})',
    ],
    'status' => [
        'label' => 'Statusänderung von Widerruf oder Reklamation',
        'subject' => '{request_type} Nr. {request_number}: {request_status}',
        'body' => 'Guten Tag {customer_name},

der Status Ihres Antrags (**{request_type}**) Nr. {request_number} wurde auf **{request_status}** geändert.

{resolution}

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Warnung vor Ablauf der Reklamationsfrist',
        'subject' => 'Fristen für Anträge laufen ab',
        'body' => 'Für diese Anträge läuft die gesetzliche Frist bald ab:

{requests}

Bearbeiten Sie sie in der Verwaltung: {admin_url}',
    ],
];
