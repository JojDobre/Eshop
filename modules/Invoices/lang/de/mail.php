<?php

return [
    'proforma' => [
        'label' => 'Proformarechnung zur Bestellung',
        'subject' => 'Proformarechnung Nr. {document_number}',
        'body' => 'Guten Tag {customer_name},

im Anhang finden Sie die Proformarechnung zur Bestellung Nr. **{order_number}**.

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'invoice' => [
        'label' => 'Rechnung nach Zahlung',
        'subject' => 'Rechnung Nr. {document_number}',
        'body' => 'Guten Tag {customer_name},

vielen Dank für Ihre Zahlung. Im Anhang finden Sie die Rechnung zur Bestellung Nr. **{order_number}**.

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
    'credit_note' => [
        'label' => 'Gutschrift',
        'subject' => 'Gutschrift Nr. {document_number}',
        'body' => 'Guten Tag {customer_name},

im Anhang finden Sie die Gutschrift zur Bestellung Nr. **{order_number}**.

[Bestellung ansehen]({order_url})

Mit freundlichen Grüßen\\
{shop_name}',
    ],
];
