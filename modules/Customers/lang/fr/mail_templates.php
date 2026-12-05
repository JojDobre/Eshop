<?php

return [
    'welcome' => [
        'label' => 'Bienvenue (après inscription)',
        'subject' => 'Bienvenue chez {shop_name}',
        'body' => 'Bonjour {customer_name},

merci pour votre inscription. Dans votre compte, vous voyez vos commandes, et votre adresse sera remplie automatiquement la prochaine fois.

[Mon compte]({account_url})

Cordialement\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Réinitialisation du mot de passe',
        'subject' => 'Nouveau mot de passe pour {shop_name}',
        'body' => 'Bonjour {customer_name},

vous avez demandé un nouveau mot de passe. Définissez-le avec ce lien (valable 60 minutes) :

[Définir un nouveau mot de passe]({reset_url})

Si vous n\'avez pas fait cette demande, ignorez cet e-mail.

Cordialement\\
{shop_name}',
    ],
];
