<?php

return [
    'newsletter_confirm' => [
        'label' => 'Confirmación del boletín',
        'subject' => 'Confirma tu suscripción – {shop_name}',
        'body' => 'Hola:

gracias por tu interés en las novedades de {shop_name}. Confirma tu suscripción haciendo clic en el enlace:

{confirm_url}

Si no te has suscrito, ignora este e-mail.

Un saludo\\
{shop_name}',
    ],
    'abandoned_cart' => [
        'label' => 'Carrito abandonado',
        'subject' => '¿Has olvidado algo en el carrito?',
        'body' => 'Hola:

estos productos siguen en tu carrito:

{cart_items}

Finaliza tu pedido aquí: {cart_url}

Un saludo\\
{shop_name}',
    ],
];
