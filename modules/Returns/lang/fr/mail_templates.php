<?php

return [
    'received' => [
        'label' => 'Rétractation ou réclamation reçue (client)',
        'subject' => '{request_type} n° {request_number} – confirmation',
        'body' => 'Bonjour {customer_name},

nous confirmons la réception de votre demande (**{request_type}**) n° **{request_number}** pour la commande n° {order_number}.

Articles : {request_items}

Nous la traiterons au plus tard le **{deadline}**. Merci d\'envoyer la marchandise à l\'adresse de la boutique, sauf accord contraire.

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nouvelle rétractation ou réclamation (marchand)',
        'subject' => '{request_type} n° {request_number} pour la commande {order_number}',
        'body' => '# {request_type} n° {request_number}

Commande n° {order_number}, client {customer_name}.

Articles : {request_items}

{reason}

Échéance : **{deadline}**

[Ouvrir dans l\'administration]({admin_url})',
    ],
    'status' => [
        'label' => 'Changement de statut d\'une rétractation ou réclamation',
        'subject' => '{request_type} n° {request_number} : {request_status}',
        'body' => 'Bonjour {customer_name},

le statut de votre demande (**{request_type}**) n° {request_number} est passé à **{request_status}**.

{resolution}

[Voir la commande]({order_url})

Cordialement\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Alerte d\'échéance de réclamation',
        'subject' => 'Les échéances des demandes approchent',
        'body' => 'Le délai légal approche pour ces demandes :

{requests}

Traitez-les dans l\'administration : {admin_url}',
    ],
];
