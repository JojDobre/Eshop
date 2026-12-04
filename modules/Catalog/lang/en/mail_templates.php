<?php

return [
    'stock_available' => [
        'label' => 'Back in stock',
        'subject' => '{product_name} is back in stock',
        'body' => 'Hello,

the item you are watching is back in stock: **{product_name}**.

[View and buy]({product_url})

Stock can run out quickly, so don’t wait too long.

Best regards\\
{shop_name}

<small>This is a one-time notification. If you no longer want it, [cancel it]({unsubscribe_url}).</small>',
    ],
];
