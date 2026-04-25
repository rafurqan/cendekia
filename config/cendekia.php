<?php

return [
    'auth' => [
        'access_token_ttl_minutes' => (int) env('API_ACCESS_TOKEN_TTL_MINUTES', 120),
        'refresh_token_ttl_days' => (int) env('API_REFRESH_TOKEN_TTL_DAYS', 30),
    ],

    'storage' => [
        'media_disk' => env('CENDEKIA_MEDIA_DISK', 'public'),
    ],

    'pagination' => [
        'default_per_page' => (int) env('PAGINATION_DEFAULT_PER_PAGE', 10),
        'per_page_options' => [10, 25, 50, 100],
        'max_per_page' => (int) env('PAGINATION_MAX_PER_PAGE', 100),
    ],
];
