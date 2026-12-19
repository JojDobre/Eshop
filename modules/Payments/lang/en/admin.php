<?php

return [
    'navigation' => 'Payments',
    'label' => 'Payment method',
    'plural' => 'Payment methods',
    'name' => 'Name',
    'type' => 'Type',
    'types' => [
        'bank_transfer' => 'Bank transfer',
        'cash_on_delivery' => 'Cash on delivery',
        'cash' => 'Pay on pickup',
        'card' => 'Online card payment',
    ],
    'description' => 'Description',
    'description_help' => 'Shown to the customer when choosing payment.',
    'instructions' => 'Instructions after ordering',
    'instructions_help' => 'Optional. Shown after the order is placed and in the confirmation e-mail.',
    'fee' => 'Fee',
    'position' => 'Order',
    'shipping_methods' => 'Allowed shipping',
    'shipping_methods_help' => 'If nothing is selected, the payment is available with every shipping method.',
    'all_shipping' => 'All',
    'is_active' => 'Active',

    'settings_tiles' => [
        'payments' => [
            'description' => 'Payment methods: transfer, cash on delivery, card, fees.',
            'keywords' => 'payment transfer cash on delivery card fee qr iban',
        ],
    ],

    'setup_step' => [
        'label' => 'Enable at least one payment method',
        'help' => 'Bank transfer, cash on delivery or card payment.',
    ],
    'summary' => '{0} No payment methods|{1} :count method · drag to reorder|[2,*] :count methods · drag to reorder',
    'name_and_shipping' => 'Payment method and allowed shipping',
    'free' => 'free',
];
