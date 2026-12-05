<?php

return [
    'newsletter_confirm' => [
        'label' => 'Conferma newsletter',
        'subject' => 'Conferma l\'iscrizione – {shop_name}',
        'body' => 'Buongiorno,

grazie per l\'interesse per le novità di {shop_name}. Conferma l\'iscrizione cliccando sul link:

{confirm_url}

Se non ti sei iscritto, ignora questa e-mail.

Cordiali saluti\\
{shop_name}',
    ],
    'abandoned_cart' => [
        'label' => 'Carrello abbandonato',
        'subject' => 'Hai dimenticato qualcosa nel carrello?',
        'body' => 'Buongiorno,

questi prodotti sono ancora nel tuo carrello:

{cart_items}

Completa l\'ordine qui: {cart_url}

Cordiali saluti\\
{shop_name}',
    ],
];
