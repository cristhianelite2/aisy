<?php

return [
    'odoo' => [
        'url' => env('ODOO_URL', 'http://127.0.0.1:8069'),
        'db' => env('ODOO_DB', 'aisy_erp'),
        'user' => env('ODOO_USER', 'admin'),
        'password' => env('ODOO_PASSWORD', 'admin'),
        'timeout' => (int) env('ODOO_TIMEOUT', 6),
    ],
    'prospecting' => [
        // Token con el que el agente extractor envía negocios a /api/prospectos.
        'import_token' => env('PROSPECTS_IMPORT_TOKEN', ''),
        'daily_limit' => (int) env('PROSPECTS_DAILY_LIMIT', 25),
        // WhatsApp de ventas al que lleva el mini-reporte (solo dígitos, con 52).
        'sales_whatsapp' => env('PROSPECTS_SALES_WHATSAPP', ''),
        'sender_name' => env('PROSPECTS_SENDER_NAME', 'Cristhian, de Aisy'),
        // Argumento de venta por giro; `demo` es el slug de un negocio de ejemplo (prueba social).
        'giros' => [
            'estetica' => [
                'label' => 'Estéticas y salones',
                'demo' => 'estetica-aura-nueva',
                'accion' => 'agendar su cita',
                'beneficio' => 'contesta a sus clientas al momento, agenda citas y le avisa qué promoción lanzar para llenar los huecos de la agenda',
            ],
            'comandas' => [
                'label' => 'Restaurantes y cafés',
                'demo' => 'taqueria-don-pepe',
                'accion' => 'hacer su pedido',
                'beneficio' => 'toma pedidos por WhatsApp sin que usted deje la cocina y le sugiere qué promover en las horas flojas',
            ],
            'tienda' => [
                'label' => 'Tiendas',
                'demo' => 'boutique-nube',
                'accion' => 'comprar o apartar',
                'beneficio' => 'responde precios y existencias, aparta productos y le dice qué clientes volver a contactar',
            ],
            'default' => [
                'demo' => null,
                'accion' => 'contactarle',
                'beneficio' => 'responde a sus clientes al momento, le organiza el día y le da ideas para vender más',
            ],
        ],
    ],
    // Para la página de estado de servicios.
    'postgres' => ['host' => env('ODOO_PG_HOST', '127.0.0.1'), 'port' => (int) env('ODOO_PG_PORT', 5439)],
    'tunnel_config' => env('TUNNEL_CONFIG', 'aisy.yml'),
    'wa_gateway' => [
        'url' => env('WA_GATEWAY_URL', 'http://127.0.0.1:8085'),
        'timeout' => (int) env('WA_GATEWAY_TIMEOUT', 6),
    ],
    'miia' => [
        'url' => rtrim((string) env('MIIA_BASE_URL', 'https://ia.ceballosleon.com'), '/'),
        'api_key' => env('MIIA_API_KEY', ''),
        'timeout' => (int) env('MIIA_TIMEOUT', 20),
    ],
    'seller_central' => [
        'url' => rtrim((string) env('SC_BASE_URL', 'https://sc.ceballosleon.com'), '/'),
        'master_key' => env('SC_MASTER_KEY', ''),
        'timeout' => (int) env('SC_TIMEOUT', 15),
    ],
];
