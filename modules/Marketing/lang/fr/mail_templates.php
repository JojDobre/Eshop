<?php

return [
    'newsletter_confirm' => [
        'label' => 'Confirmation de la newsletter',
        'subject' => 'Confirmez votre inscription – {shop_name}',
        'body' => 'Bonjour,

merci de votre intérêt pour les actualités de {shop_name}. Confirmez votre inscription en cliquant sur le lien :

{confirm_url}

Si vous ne vous êtes pas inscrit, ignorez cet e-mail.

Cordialement\\
{shop_name}',
    ],
    'abandoned_cart' => [
        'label' => 'Panier abandonné',
        'subject' => 'Vous avez oublié quelque chose dans votre panier ?',
        'body' => 'Bonjour,

ces produits sont toujours dans votre panier :

{cart_items}

Finalisez votre commande ici : {cart_url}

Cordialement\\
{shop_name}',
    ],
];
