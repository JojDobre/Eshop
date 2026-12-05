<?php

return [
    'product' => 'Producto',
    'quantity' => 'Cant.',
    'price' => 'Precio',
    'discount' => 'Descuento (:code)',
    'pay_online' => 'Pagar el pedido con tarjeta',
    'document_meta' => 'Tienda :shop · versión :version vigente desde el :date',
    'qr_message' => 'Pedido :number',
    'total' => 'Total',
    'confirmation' => [
        'subject' => 'Confirmación del pedido n.º :number',
        'heading' => 'Gracias por tu pedido',
        'intro' => 'Hola, :name: hemos recibido tu pedido n.º :number. Te mantendremos informado de los siguientes pasos.',
        'view_order' => 'Ver el pedido',
        'thanks' => 'Un saludo',
    ],
    'bank' => [
        'heading' => 'Datos de pago',
        'account' => 'Número de cuenta (IBAN)',
        'variable_symbol' => 'Concepto del pago',
        'amount' => 'Importe',
    ],
    'notification' => [
        'subject' => 'Nuevo pedido n.º :number',
        'heading' => 'Nuevo pedido n.º :number',
        'shipping_payment' => 'Envío: :shipping, pago: :payment.',
        'open' => 'Abrir en la administración',
    ],
    'track_shipment' => 'Seguir el envío :number',
    'voucher_paid' => 'Pagado con tarjeta regalo',
    'amount_due' => 'Importe a pagar',
    'voucher_valid_until' => 'válida hasta el :date',
    'cancel_notice' => 'Si el pago no llega antes del :date, cancelaremos el pedido.',
];
