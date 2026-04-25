<?php

return [
    'host' => env('RABBITMQ_HOST', env('BBITMQ_HOST', '127.0.0.1')),
    'port' => (int) env('RABBITMQ_PORT', 5672),
    'username' => env('RABBITMQ_USERNAME', env('RABBITMQ_USER', 'guest')),
    'password' => env('RABBITMQ_PASSWORD', 'guest'),
    'vhost' => env('RABBITMQ_VHOST', '/'),
    'connection_timeout' => (float) env('RABBITMQ_CONNECTION_TIMEOUT', 3.0),
    'read_write_timeout' => (float) env('RABBITMQ_READ_WRITE_TIMEOUT', 3.0),
    'heartbeat' => (int) env('RABBITMQ_HEARTBEAT', 0),

    'email' => [
        'queue' => env('RABBITMQ_EMAIL_QUEUE', 'emails'),
        'exchange' => env('RABBITMQ_EMAIL_EXCHANGE', ''),
        'exchange_type' => env('RABBITMQ_EMAIL_EXCHANGE_TYPE', 'direct'),
        'routing_key' => env('RABBITMQ_EMAIL_ROUTING_KEY', 'emails'),
    ],
];
