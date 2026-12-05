<?php

return [
    'confirmation' => [
        'label' => 'Confirmación del pedido (cliente)',
        'subject' => 'Confirmación del pedido n.º {order_number}',
        'body' => '# Gracias por tu pedido

Hola, {customer_name}:

hemos recibido tu pedido n.º **{order_number}**. Te mantendremos informado de los siguientes pasos.

{order_items}

{payment_details}

{shipping_details}

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nuevo pedido (vendedor)',
        'subject' => 'Nuevo pedido n.º {order_number}',
        'body' => '# Nuevo pedido n.º {order_number}

**{customer_name}** ({customer_email}, {customer_phone}) – total **{order_total}**.

{order_items}

Envío: {shipping_method}, pago: {payment_method}.

{customer_note}

[Abrir en la administración]({admin_url})',
    ],
    'status_processing' => [
        'label' => 'Pedido en preparación',
        'subject' => 'El pedido n.º {order_number} está en preparación',
        'body' => 'Hola, {customer_name}:

hemos empezado a preparar tu pedido n.º **{order_number}**.

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'status_ready_for_pickup' => [
        'label' => 'Pedido listo para recoger',
        'subject' => 'El pedido n.º {order_number} está listo para recoger',
        'body' => 'Hola, {customer_name}:

tu pedido n.º **{order_number}** está listo para recoger.

{shipping_details}

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'status_shipped' => [
        'label' => 'Pedido enviado',
        'subject' => 'El pedido n.º {order_number} se ha enviado',
        'body' => 'Hola, {customer_name}:

tu pedido n.º **{order_number}** se ha entregado al transportista.

{shipping_details}

{tracking}

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'status_completed' => [
        'label' => 'Pedido completado',
        'subject' => 'El pedido n.º {order_number} está completado',
        'body' => 'Hola, {customer_name}:

tu pedido n.º **{order_number}** está completado. Gracias por tu compra.

Un saludo\\
{shop_name}',
    ],
    'status_cancelled' => [
        'label' => 'Pedido cancelado',
        'subject' => 'El pedido n.º {order_number} se ha cancelado',
        'body' => 'Hola, {customer_name}:

tu pedido n.º **{order_number}** se ha cancelado. Si tienes alguna pregunta, responde a este e-mail.

Un saludo\\
{shop_name}',
    ],
    'downloads' => [
        'label' => 'Enlaces de descarga',
        'subject' => 'Archivos del pedido n.º {order_number}',
        'body' => 'Hola, {customer_name}:

gracias por tu compra. Descarga tus archivos aquí:

{download_links}

También encontrarás los enlaces en la página del pedido: {order_url}

Un saludo\\
{shop_name}',
    ],
    'payment_reminder' => [
        'label' => 'Recordatorio de pago',
        'subject' => 'Recordatorio de pago del pedido n.º {order_number}',
        'body' => 'Hola, {customer_name}:

todavía no hemos recibido el pago del pedido n.º {order_number} por {order_total}. Si ya has pagado, gracias, e ignora este e-mail: el pago puede tardar un día en llegar.

{payment_details}

{cancel_notice}

Tu pedido: {order_url}

Un saludo\\
{shop_name}',
    ],
    'gift_voucher' => [
        'label' => 'Tarjeta regalo',
        'subject' => 'Tu tarjeta regalo – {shop_name}',
        'body' => 'Hola, {customer_name}:

gracias por comprar una tarjeta regalo. Aquí tienes el código:

{voucher_codes}

Introdúcelo en el carrito en {shop_url}. La tarjeta se puede usar en varios pedidos.

Un saludo\\
{shop_name}',
    ],
];
