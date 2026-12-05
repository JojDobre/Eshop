<?php

return [
    'welcome' => [
        'label' => 'Benvenuto (dopo la registrazione)',
        'subject' => 'Benvenuto in {shop_name}',
        'body' => 'Gentile {customer_name},

grazie per esserti registrato. Nel tuo account vedi i tuoi ordini e la prossima volta l\'indirizzo verrà compilato automaticamente.

[Il mio account]({account_url})

Cordiali saluti\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Reimpostazione password',
        'subject' => 'Nuova password per {shop_name}',
        'body' => 'Gentile {customer_name},

hai richiesto una nuova password. Impostala con questo link (valido 60 minuti):

[Imposta una nuova password]({reset_url})

Se non hai richiesto una nuova password, ignora questa e-mail.

Cordiali saluti\\
{shop_name}',
    ],
];
