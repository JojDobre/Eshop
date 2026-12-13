<?php

return [
    'title' => 'Accounting exports',
    'help' => 'XML for import into accounting software. Before the first import, verify the result on a copy of your accounting data.',
    'format' => 'Format',
    'documents' => 'Documents',
    'invoices' => 'Invoices',
    'credit_notes' => 'Credit notes',
    'orders' => 'Orders',
    'from' => 'From',
    'to' => 'To',
    'download' => 'Download XML',
    'recent' => 'Recently downloaded',
    'empty' => 'There are no documents in the selected period.',
    'subheading_short' => 'XML for Pohoda or Money S3',
    'subheading' => 'XML for importing invoices and credit notes into accounting software.',
    'export' => 'Export',
    'total' => 'Total',
    'summary_title' => 'For :period',
    'summary_count' => '{0} There are no documents in this period.|{1} :count document goes into one XML file.|[2,*] :count documents go into one XML file.',
    'verify_note' => 'Before the first import, check the result on a copy of your accounting data.',
    'formats' => [
        'pohoda' => ['name' => 'Pohoda', 'description' => 'Stormware · XML dataPack'],
        'money_s3' => ['name' => 'Money S3', 'description' => 'Solitea · XML'],
    ],
];
