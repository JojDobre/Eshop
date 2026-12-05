<?php

return [
    'received' => [
        'label' => 'Recesso o reclamo ricevuto (cliente)',
        'subject' => '{request_type} n. {request_number} – conferma',
        'body' => 'Gentile {customer_name},

confermiamo di aver ricevuto la tua richiesta (**{request_type}**) n. **{request_number}** per l\'ordine n. {order_number}.

Articoli: {request_items}

La gestiremo entro il **{deadline}**. Invia la merce all\'indirizzo del negozio, salvo diverso accordo.

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nuovo recesso o reclamo (venditore)',
        'subject' => '{request_type} n. {request_number} per l\'ordine {order_number}',
        'body' => '# {request_type} n. {request_number}

Ordine n. {order_number}, cliente {customer_name}.

Articoli: {request_items}

{reason}

Scadenza: **{deadline}**

[Apri nell\'amministrazione]({admin_url})',
    ],
    'status' => [
        'label' => 'Cambio di stato di recesso o reclamo',
        'subject' => '{request_type} n. {request_number}: {request_status}',
        'body' => 'Gentile {customer_name},

lo stato della tua richiesta (**{request_type}**) n. {request_number} è cambiato in **{request_status}**.

{resolution}

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Avviso di scadenza del reclamo',
        'subject' => 'Le scadenze delle richieste si avvicinano',
        'body' => 'Per queste richieste si avvicina il termine di legge:

{requests}

Gestiscile nell\'amministrazione: {admin_url}',
    ],
];
