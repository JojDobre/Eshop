<?php

return [
    'welcome' => [
        'label' => 'Powitanie (po rejestracji)',
        'subject' => 'Witamy w {shop_name}',
        'body' => 'Dzień dobry {customer_name},

dziękujemy za rejestrację. Na koncie zobaczysz swoje zamówienia, a adres uzupełni się przy kolejnym zakupie automatycznie.

[Moje konto]({account_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Odnowienie hasła',
        'subject' => 'Nowe hasło do {shop_name}',
        'body' => 'Dzień dobry {customer_name},

poprosiłeś o nowe hasło. Ustaw je przez ten link (ważny 60 minut):

[Ustaw nowe hasło]({reset_url})

Jeśli nie prosiłeś o nowe hasło, zignoruj tę wiadomość.

Pozdrawiamy\\
{shop_name}',
    ],
];
