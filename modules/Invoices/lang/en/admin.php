<?php

return [
    'label' => 'Document',
    'plural' => 'Documents',
    'number' => 'Number',
    'type' => 'Type',
    'issued_at' => 'Issued',
    'customer' => 'Customer',
    'total' => 'Amount',
    'sent_at' => 'Sent',
    'order' => 'Order',
    'download' => 'Download PDF',
    'send' => 'Send to customer',
    'sent' => 'The document has been sent to :email.',
    'send_failed' => 'The document could not be sent',
    'issue' => 'Issue: :type',
    'issued' => 'The document has been issued.',
    'issue_credit_note' => 'Issue credit note',
    'credit_note_help' => 'A credit note for the full invoice amount will be issued. The invoice stays unchanged.',
    'this_month' => 'This month',
    'settings' => [
        'title' => 'Documents',
        'section_numbering' => 'Numbering',
        'section_numbering_help' => 'Document number = prefix + year + sequence, e.g. 202600001 or ZF202600001.',
        'invoice_prefix' => 'Invoice prefix',
        'proforma_prefix' => 'Proforma prefix',
        'credit_note_prefix' => 'Credit note prefix',
        'section_automation' => 'Issuing',
        'issue_proforma' => 'Attach a proforma invoice to the order confirmation for bank transfer payments',
        'issue_invoice_when_paid' => 'Issue an invoice when the order is paid and send it to the customer',
        'due_days' => 'Due in (days)',
        'footer' => 'Document footer text',
        'footer_help' => 'E.g. a thank you note or business register details.',
    ],

    'settings_tiles' => [
        'invoices' => [
            'description' => 'Invoice numbering, due date and when invoices are issued.',
            'keywords' => 'invoice numbering due date proforma credit note',
        ],
    ],
];
