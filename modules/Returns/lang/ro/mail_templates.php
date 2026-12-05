<?php

return [
    'received' => [
        'label' => 'Retragere sau reclamație primită (client)',
        'subject' => '{request_type} nr. {request_number} – confirmare',
        'body' => 'Bună ziua, {customer_name},

confirmăm primirea solicitării dvs. (**{request_type}**) nr. **{request_number}** pentru comanda nr. {order_number}.

Produse: {request_items}

O vom soluționa cel târziu până la **{deadline}**. Trimiteți marfa la adresa magazinului, dacă nu s-a convenit altfel.

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'notification' => [
        'label' => 'Retragere sau reclamație nouă (comerciant)',
        'subject' => '{request_type} nr. {request_number} pentru comanda {order_number}',
        'body' => '# {request_type} nr. {request_number}

Comanda nr. {order_number}, client {customer_name}.

Produse: {request_items}

{reason}

Termen: **{deadline}**

[Deschide în administrare]({admin_url})',
    ],
    'status' => [
        'label' => 'Schimbarea stării retragerii sau reclamației',
        'subject' => '{request_type} nr. {request_number}: {request_status}',
        'body' => 'Bună ziua, {customer_name},

starea solicitării dvs. (**{request_type}**) nr. {request_number} s-a schimbat în **{request_status}**.

{resolution}

[Vezi comanda]({order_url})

Cu stimă\\
{shop_name}',
    ],
    'deadline_warning' => [
        'label' => 'Avertizare termen reclamație',
        'subject' => 'Se apropie termenele solicitărilor',
        'body' => 'Pentru aceste solicitări se apropie termenul legal:

{requests}

Soluționați-le în administrare: {admin_url}',
    ],
];
