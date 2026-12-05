<?php

return [
    'confirmation' => [
        'label' => 'Potwierdzenie zamówienia (klient)',
        'subject' => 'Potwierdzenie zamówienia nr {order_number}',
        'body' => '# Dziękujemy za zamówienie

Dzień dobry {customer_name},

otrzymaliśmy Twoje zamówienie nr **{order_number}**. O kolejnych krokach będziemy Cię informować.

{order_items}

{payment_details}

{shipping_details}

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nowe zamówienie (sprzedawca)',
        'subject' => 'Nowe zamówienie nr {order_number}',
        'body' => '# Nowe zamówienie nr {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – razem **{order_total}**.

{order_items}

Dostawa: {shipping_method}, płatność: {payment_method}.

{customer_note}

[Otwórz w panelu]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Zamówienie w realizacji',
        'subject' => 'Zamówienie nr {order_number} jest w realizacji',
        'body' => 'Dzień dobry {customer_name},

rozpoczęliśmy realizację Twojego zamówienia nr **{order_number}**.

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Zamówienie gotowe do odbioru',
        'subject' => 'Zamówienie nr {order_number} jest gotowe do odbioru',
        'body' => 'Dzień dobry {customer_name},

Twoje zamówienie nr **{order_number}** jest gotowe do odbioru.

{shipping_details}

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Zamówienie wysłane',
        'subject' => 'Zamówienie nr {order_number} zostało wysłane',
        'body' => 'Dzień dobry {customer_name},

Twoje zamówienie nr **{order_number}** zostało przekazane do doręczenia.

{shipping_details}

{tracking}

[Zobacz zamówienie]({order_url})

Pozdrawiamy\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Zamówienie zrealizowane',
        'subject' => 'Zamówienie nr {order_number} zostało zrealizowane',
        'body' => 'Dzień dobry {customer_name},

Twoje zamówienie nr **{order_number}** zostało zrealizowane. Dziękujemy za zakupy.

Pozdrawiamy\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Zamówienie anulowane',
        'subject' => 'Zamówienie nr {order_number} zostało anulowane',
        'body' => 'Dzień dobry {customer_name},

Twoje zamówienie nr **{order_number}** zostało anulowane. W razie pytań odpowiedz na tę wiadomość.

Pozdrawiamy\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Linki do pobrania',
        'subject' => 'Pliki do zamówienia nr {order_number}',
        'body' => 'Dzień dobry {customer_name},

dziękujemy za zakup. Pliki pobierzesz tutaj:

{download_links}

Linki znajdziesz też na stronie zamówienia: {order_url}

Pozdrawiamy\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Przypomnienie o płatności',
        'subject' => 'Przypomnienie o płatności za zamówienie nr {order_number}',
        'body' => 'Dzień dobry {customer_name},

nie otrzymaliśmy jeszcze płatności za zamówienie nr {order_number} na kwotę {order_total}. Jeśli już zapłaciłeś, dziękujemy i prosimy zignorować tę wiadomość – płatność może dotrzeć dzień później.

{payment_details}

{cancel_notice}

Twoje zamówienie: {order_url}

Pozdrawiamy\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Bon podarunkowy',
        'subject' => 'Twój bon podarunkowy – {shop_name}',
        'body' => 'Dzień dobry {customer_name},

dziękujemy za zakup bonu podarunkowego. Oto kod:

{voucher_codes}

Kod wpiszesz w koszyku na {shop_url}. Bon można wykorzystać w kilku zamówieniach.

Pozdrawiamy\\
{shop_name}',
    ],
];
