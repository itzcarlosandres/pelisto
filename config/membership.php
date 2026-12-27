<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Niveles de membresía
    |--------------------------------------------------------------------------
    |
    | Cada nivel define su etiqueta visible y la lista de beneficios que
    | desbloquea. Los beneficios se consultan por nombre desde el código
    | (nunca por nivel), de modo que se pueden mover entre niveles sin
    | tocar la aplicación.
    |
    */

    'require_membership' => true,

    'show_membership_nav' => true,

    'default_tier' => 'free',

    /*
    |--------------------------------------------------------------------------
    | Planes de pago
    |--------------------------------------------------------------------------
    |
    | Cada plan define el nivel que activa, su duración en días y el precio.
    | Los pagos son manuales: el usuario paga por fuera y envía la solicitud
    | desde su cuenta; un administrador la aprueba desde el panel.
    |
    */

    'currency' => 'USD',

    'currency_symbol' => '$',

    'plans' => [
        'supporter-1m' => [
            'tier' => 'supporter',
            'label' => 'Colaborador · 1 mes',
            'days' => 30,
            'price' => 5.00,
        ],
        'supporter-1y' => [
            'tier' => 'supporter',
            'label' => 'Colaborador · 1 año',
            'days' => 365,
            'price' => 45.00,
        ],
        'premium-1m' => [
            'tier' => 'premium',
            'label' => 'Premium · 1 mes',
            'days' => 30,
            'price' => 10.00,
        ],
        'premium-3m' => [
            'tier' => 'premium',
            'label' => 'Premium · 3 meses',
            'days' => 90,
            'price' => 25.00,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Métodos de pago manuales
    |--------------------------------------------------------------------------
    |
    | Instrucciones que se muestran al usuario al enviar su solicitud. Sustituye
    | los datos de ejemplo por tus cuentas reales.
    |
    */

    'payment_methods' => [
        'transfer' => [
            'label' => 'Transferencia bancaria',
            'instructions' => 'Transfiere el importe a la cuenta que te indique el equipo y adjunta el comprobante. Indica tu correo en el concepto.',
        ],
        'paypal' => [
            'label' => 'PayPal',
            'instructions' => 'Envía el importe a pagos@ejemplo.com (amigos y familiares) y pega aquí el identificador de la transacción.',
        ],
        'binance' => [
            'label' => 'Binance Pay / USDT',
            'instructions' => 'Envía USDT (red TRC20) a la dirección TXXXXXXX y pega el hash de la transacción.',
        ],
        'nequi' => [
            'label' => 'Nequi',
            'instructions' => 'Envía el importe al 300 000 0000 y pega el número de comprobante.',
        ],
    ],

    'tiers' => [
        'free' => [
            'label' => 'Registrado',
            'badge_color' => 'gray',
            'benefits' => [],
        ],
        'supporter' => [
            'label' => 'Colaborador',
            'badge_color' => 'success',
            'benefits' => [
                'torrent_downloads',
                'direct_downloads',
                'online_videos',
                'member_badge',
                'priority_requests',
            ],
        ],
        'premium' => [
            'label' => 'Premium',
            'badge_color' => 'warning',
            'benefits' => [
                'torrent_downloads',
                'direct_downloads',
                'online_videos',
                'member_badge',
                'priority_requests',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Beneficios
    |--------------------------------------------------------------------------
    |
    | Descripción legible de cada beneficio, usada en la página de membresía.
    |
    */

    'benefits' => [
        'torrent_downloads' => 'Descargas por magnet y archivo .torrent',
        'direct_downloads' => 'Enlaces de descarga directa (Mega, Drive, Mediafire…)',
        'online_videos' => 'Reproducción online (vídeos embebidos)',
        'member_badge' => 'Insignia de miembro en tu perfil y comentarios',
        'priority_requests' => 'Prioridad al revisar tus pedidos de contenido',
    ],

];
