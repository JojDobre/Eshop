<?php

return [
    'proforma' => [
        'label' => 'Fattura proforma per l\'ordine',
        'subject' => 'Fattura proforma n. {document_number}',
        'body' => 'Gentile {customer_name},

in allegato trovi la fattura proforma per l\'ordine n. **{order_number}**.

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Fattura dopo il pagamento',
        'subject' => 'Fattura n. {document_number}',
        'body' => 'Gentile {customer_name},

grazie per il pagamento. In allegato trovi la fattura per l\'ordine n. **{order_number}**.

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Nota di credito',
        'subject' => 'Nota di credito n. {document_number}',
        'body' => 'Gentile {customer_name},

in allegato trovi la nota di credito per l\'ordine n. **{order_number}**.

[Vedi l\'ordine]({order_url})

Cordiali saluti\\
{shop_name}',
    ],
];
