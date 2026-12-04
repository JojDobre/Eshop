<?php

return [
    'welcome' => [
        'label' => 'Willkommen (nach der Registrierung)',
        'subject' => 'Willkommen bei {shop_name}',
        'body' => 'Guten Tag {customer_name},

vielen Dank für Ihre Registrierung. In Ihrem Konto sehen Sie Ihre Bestellungen, und Ihre Adresse wird beim nächsten Mal automatisch ausgefüllt.

[Mein Konto]({account_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Passwort zurücksetzen',
        'subject' => 'Neues Passwort für {shop_name}',
        'body' => 'Guten Tag {customer_name},

Sie haben ein neues Passwort angefordert. Legen Sie es über diesen Link fest (60 Minuten gültig):

[Neues Passwort festlegen]({reset_url})

Wenn Sie kein neues Passwort angefordert haben, ignorieren Sie diese E-Mail.

Mit freundlichen Grüßen\\
{shop_name}',
    ],
];
