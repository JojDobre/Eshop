<?php

return [
    'confirmation' => [
        'label' => 'Confirmation de commande (client)',
        'subject' => 'Confirmation de commande n° {order_number}',
        'body' => '# Merci pour votre commande

Bonjour {customer_name},

nous avons bien reçu votre commande n° **{order_number}**. Nous vous tiendrons informé des prochaines étapes.

{order_items}

{payment_details}

{shipping_details}

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nouvelle commande (marchand)',
        'subject' => 'Nouvelle commande n° {order_number}',
        'body' => '# Nouvelle commande n° {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – total **{order_total}**.

{order_items}

Livraison : {shipping_method}, paiement : {payment_method}.

{customer_note}

[Ouvrir dans l\'administration]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Commande en préparation',
        'subject' => 'La commande n° {order_number} est en préparation',
        'body' => 'Bonjour {customer_name},

nous avons commencé à préparer votre commande n° **{order_number}**.

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Commande prête à retirer',
        'subject' => 'La commande n° {order_number} est prête à retirer',
        'body' => 'Bonjour {customer_name},

votre commande n° **{order_number}** est prête à être retirée.

{shipping_details}

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Commande expédiée',
        'subject' => 'La commande n° {order_number} a été expédiée',
        'body' => 'Bonjour {customer_name},

votre commande n° **{order_number}** a été remise au transporteur.

{shipping_details}

{tracking}

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Commande terminée',
        'subject' => 'La commande n° {order_number} est terminée',
        'body' => 'Bonjour {customer_name},

votre commande n° **{order_number}** est terminée. Merci pour votre achat.

Cordialement\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Commande annulée',
        'subject' => 'La commande n° {order_number} a été annulée',
        'body' => 'Bonjour {customer_name},

votre commande n° **{order_number}** a été annulée. Pour toute question, répondez à cet e-mail.

Cordialement\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Liens de téléchargement',
        'subject' => 'Fichiers de la commande n° {order_number}',
        'body' => 'Bonjour {customer_name},

merci pour votre achat. Téléchargez vos fichiers ici :

{download_links}

Vous trouverez aussi les liens sur la page de la commande : {order_url}

Cordialement\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Rappel de paiement',
        'subject' => 'Rappel de paiement pour la commande n° {order_number}',
        'body' => 'Bonjour {customer_name},

nous n\'avons pas encore reçu le paiement de la commande n° {order_number} d\'un montant de {order_total}. Si vous avez déjà payé, merci, et ignorez cet e-mail – le paiement peut arriver avec un jour de retard.

{payment_details}

{cancel_notice}

Votre commande : {order_url}

Cordialement\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Carte cadeau',
        'subject' => 'Votre carte cadeau – {shop_name}',
        'body' => 'Bonjour {customer_name},

merci pour l\'achat d\'une carte cadeau. Voici le code :

{voucher_codes}

Saisissez le code dans le panier sur {shop_url}. La carte peut être utilisée en plusieurs fois.

Cordialement\\
{shop_name}',
    ],
];
