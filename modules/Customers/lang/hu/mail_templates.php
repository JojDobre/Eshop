<?php

return [
    'welcome' => [
        'label' => 'Üdvözlés (regisztráció után)',
        'subject' => 'Üdvözöljük a(z) {shop_name} oldalon',
        'body' => 'Kedves {customer_name}!

Köszönjük a regisztrációt. A fiókjában látja a rendeléseit, és a címe legközelebb automatikusan kitöltődik.

[Fiókom]({account_url})

Üdvözlettel\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Jelszó visszaállítása',
        'subject' => 'Új jelszó – {shop_name}',
        'body' => 'Kedves {customer_name}!

Új jelszót kért. Ezen a linken állíthatja be (60 percig érvényes):

[Új jelszó beállítása]({reset_url})

Ha nem Ön kért új jelszót, hagyja figyelmen kívül ezt az e-mailt.

Üdvözlettel\\
{shop_name}',
    ],
];
