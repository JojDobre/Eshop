<?php

return [
    'request' => [
        'label' => 'Demande d\'avis',
        'subject' => 'Êtes-vous satisfait de votre commande n° {order_number} ?',
        'body' => 'Bonjour {customer_name},

merci pour votre commande. Nous serions ravis que vous évaluiez les produits achetés – cela aide les autres clients :

{review_url}

Cordialement\\
{shop_name}',
    ],
];
