<?php

return [
    'received' => [
        'label' => 'Desistimiento o reclamación recibidos (cliente)',
        'subject' => '{request_type} n.º {request_number} – confirmación',
        'body' => 'Hola, {customer_name}:

confirmamos la recepción de tu solicitud (**{request_type}**) n.º **{request_number}** del pedido n.º {order_number}.

Artículos: {request_items}

La resolveremos como muy tarde el **{deadline}**. Envía la mercancía a la dirección de la tienda, salvo que se acuerde otra cosa.

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Nuevo desistimiento o reclamación (vendedor)',
        'subject' => '{request_type} n.º {request_number} del pedido {order_number}',
        'body' => '# {request_type} n.º {request_number}

Pedido n.º {order_number}, cliente {customer_name}.

Artículos: {request_items}

{reason}

Plazo: **{deadline}**

[Abrir en la administración]({admin_url})',
    ],
    'status' => [
        'label' => 'Cambio de estado de desistimiento o reclamación',
        'subject' => '{request_type} n.º {request_number}: {request_status}',
        'body' => 'Hola, {customer_name}:

el estado de tu solicitud (**{request_type}**) n.º {request_number} ha cambiado a **{request_status}**.

{resolution}

[Ver el pedido]({order_url})

Un saludo\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Aviso de plazo de reclamación',
        'subject' => 'Se acercan los plazos de las solicitudes',
        'body' => 'El plazo legal se acerca para estas solicitudes:

{requests}

Resuélvelas en la administración: {admin_url}',
    ],
];
