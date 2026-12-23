<?php

return [
    'lectura' => [
        'host' => env('TIENDA_DEMO_HOST', '127.0.0.1'),
        'puerto' => (int) env('TIENDA_DEMO_PORT', 3306),
        'base' => env('TIENDA_DEMO_DATABASE', 'rkhklybi_QueryBI_TiendaDemo'),
        'usuario' => env('TIENDA_DEMO_USERNAME', 'querybi_lector_demo'),
        'usuario_registrado' => env('TIENDA_DEMO_REGISTERED_USERNAME'),
        'clave' => env('TIENDA_DEMO_PASSWORD', ''),
    ],
];
