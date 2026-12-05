<?php

return [
    'welcome' => [
        'label' => 'Bun venit (după înregistrare)',
        'subject' => 'Bun venit la {shop_name}',
        'body' => 'Bună ziua, {customer_name},

vă mulțumim pentru înregistrare. În cont vedeți comenzile, iar adresa se completează automat data viitoare.

[Contul meu]({account_url})

Cu stimă\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Resetare parolă',
        'subject' => 'Parolă nouă pentru {shop_name}',
        'body' => 'Bună ziua, {customer_name},

ați solicitat o parolă nouă. Setați-o prin acest link (valabil 60 de minute):

[Setează o parolă nouă]({reset_url})

Dacă nu ați solicitat o parolă nouă, ignorați acest e-mail.

Cu stimă\\
{shop_name}',
    ],
];
