<?php

return [
    'proforma' => [
        'label' => 'Facture pro forma de la commande',
        'subject' => 'Facture pro forma n° {document_number}',
        'body' => 'Bonjour {customer_name},

veuillez trouver ci-joint la facture pro forma de la commande n° **{order_number}**.

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Facture après paiement',
        'subject' => 'Facture n° {document_number}',
        'body' => 'Bonjour {customer_name},

merci pour votre paiement. Veuillez trouver ci-joint la facture de la commande n° **{order_number}**.

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Avoir',
        'subject' => 'Avoir n° {document_number}',
        'body' => 'Bonjour {customer_name},

veuillez trouver ci-joint l\'avoir de la commande n° **{order_number}**.

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
];
