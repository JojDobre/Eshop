<?php

return [
    'welcome' => [
        'label' => 'Bienvenida (tras el registro)',
        'subject' => 'Bienvenido a {shop_name}',
        'body' => 'Hola, {customer_name}:

gracias por registrarte. En tu cuenta verás tus pedidos y la próxima vez tu dirección se rellenará automáticamente.

[Mi cuenta]({account_url})

Un saludo\\
{shop_name}',
    ],
    'password_reset' => [
        'label' => 'Restablecer contraseña',
        'subject' => 'Nueva contraseña para {shop_name}',
        'body' => 'Hola, {customer_name}:

has solicitado una nueva contraseña. Establécela con este enlace (válido 60 minutos):

[Establecer nueva contraseña]({reset_url})

Si no has solicitado una nueva contraseña, ignora este e-mail.

Un saludo\\
{shop_name}',
    ],
];
