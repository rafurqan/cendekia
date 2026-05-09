<?php

return [
    'auth' => [
        'access_token_ttl_minutes' => (int) env('API_ACCESS_TOKEN_TTL_MINUTES', 120),
        'refresh_token_ttl_days' => (int) env('API_REFRESH_TOKEN_TTL_DAYS', 30),
    ],

    'storage' => [
        'media_disk' => env('CENDEKIA_MEDIA_DISK', 'public'),
        'document_disk' => env('CENDEKIA_DOCUMENT_DISK', 'minio'),
        'ppdb_upload_disk' => env('CENDEKIA_PPDB_UPLOAD_DISK', env('CENDEKIA_DOCUMENT_DISK', 'minio')),
    ],

    'pagination' => [
        'default_per_page' => (int) env('PAGINATION_DEFAULT_PER_PAGE', 10),
        'per_page_options' => [10, 25, 50, 100],
        'max_per_page' => (int) env('PAGINATION_MAX_PER_PAGE', 100),
    ],

    'audit' => [
        'retention_days' => (int) env('CENDEKIA_AUDIT_RETENTION_DAYS', 365),
        'archive_disk' => env('CENDEKIA_AUDIT_ARCHIVE_DISK', env('CENDEKIA_DOCUMENT_DISK', 'minio')),
        'archive_path' => env('CENDEKIA_AUDIT_ARCHIVE_PATH', 'archives/audit-logs'),
        'archive_schedule' => env('CENDEKIA_AUDIT_ARCHIVE_SCHEDULE', '02:30'),
    ],

    'security' => [
        'content_security_policy' => env('CENDEKIA_CONTENT_SECURITY_POLICY', ''),
    ],
];
