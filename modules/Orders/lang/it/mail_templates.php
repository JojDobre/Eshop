<?php

return [
    'confirmation' => [
        'label' => 'Conferma ordine (cliente)',
        'subject' => 'Conferma ordine n. {order_number}',
        'body' => '# Grazie per il tuo ordine

Gentile {customer_name},

abbiamo ricevuto il tuo ordine n. **{order_number}**. Ti terremo aggiornato sui prossimi passi.

{order_items}

{payment_details}

{shipping_details}

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nuovo ordine (venditore)',
        'subject' => 'Nuovo ordine n. {order_number}',
        'body' => '# Nuovo ordine n. {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – totale **{order_total}**.

{order_items}

Spedizione: {shipping_method}, pagamento: {payment_method}.

{customer_note}

[Apri nell\'amministrazione]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Ordine in lavorazione',
        'subject' => 'L\'ordine n. {order_number} è in lavorazione',
        'body' => 'Gentile {customer_name},

abbiamo iniziato a lavorare al tuo ordine n. **{order_number}**.

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Ordine pronto per il ritiro',
        'subject' => 'L\'ordine n. {order_number} è pronto per il ritiro',
        'body' => 'Gentile {customer_name},

il tuo ordine n. **{order_number}** è pronto per il ritiro.

{shipping_details}

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Ordine spedito',
        'subject' => 'L\'ordine n. {order_number} è stato spedito',
        'body' => 'Gentile {customer_name},

il tuo ordine n. **{order_number}** è stato affidato al corriere.

{shipping_details}

{tracking}

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Ordine completato',
        'subject' => 'L\'ordine n. {order_number} è completato',
        'body' => 'Gentile {customer_name},

il tuo ordine n. **{order_number}** è completato. Grazie per aver acquistato da noi.

Cordiali saluti\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Ordine annullato',
        'subject' => 'L\'ordine n. {order_number} è stato annullato',
        'body' => 'Gentile {customer_name},

il tuo ordine n. **{order_number}** è stato annullato. Per qualsiasi domanda rispondi a questa e-mail.

Cordiali saluti\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Link per il download',
        'subject' => 'File dell\'ordine n. {order_number}',
        'body' => 'Gentile {customer_name},

grazie per l\'acquisto. Scarica i tuoi file qui:

{download_links}

Trovi i link anche nella pagina dell\'ordine: {order_url}

Cordiali saluti\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Promemoria di pagamento',
        'subject' => 'Promemoria di pagamento per l\'ordine n. {order_number}',
        'body' => 'Gentile {customer_name},

non abbiamo ancora ricevuto il pagamento dell\'ordine n. {order_number} di {order_total}. Se hai già pagato, grazie e ignora questa e-mail – il pagamento può arrivare con un giorno di ritardo.

{payment_details}

{cancel_notice}

Il tuo ordine: {order_url}

Cordiali saluti\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Buono regalo',
        'subject' => 'Il tuo buono regalo – {shop_name}',
        'body' => 'Gentile {customer_name},

grazie per aver acquistato un buono regalo. Ecco il codice:

{voucher_codes}

Inserisci il codice nel carrello su {shop_url}. Il buono può essere usato in più ordini.

Cordiali saluti\\
{shop_name}',
    ],
];
