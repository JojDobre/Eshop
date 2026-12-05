<?php

return [
    'welcome' => [
        'label' => 'Dobrodošlica (nakon registracije)',
        'subject' => 'Dobro došli u {shop_name}',
        'body' => 'Poštovani {customer_name},

hvala na registraciji. U računu vidite svoje narudžbe, a adresa će se idući put ispuniti automatski.

[Moj račun]({account_url})

Srdačan pozdrav\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Ponovno postavljanje lozinke',
        'subject' => 'Nova lozinka za {shop_name}',
        'body' => 'Poštovani {customer_name},

zatražili ste novu lozinku. Postavite je putem ove poveznice (vrijedi 60 minuta):

[Postavi novu lozinku]({reset_url})

Ako niste tražili novu lozinku, zanemarite ovu poruku.

Srdačan pozdrav\\
{shop_name}',
    ],
];
