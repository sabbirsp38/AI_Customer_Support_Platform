<?php

return [
    'paths' => ['api/*', 'widget/*', 'sanctum/csrf-cookie', 'broadcasting/auth'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', env('FRONTEND_URL', 'http://localhost:3000')))))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Requested-With', 'X-XSRF-TOKEN', 'X-Request-ID', 'X-CSRF-TOKEN', 'X-Organization', 'X-Visitor-Token', 'X-Parent-Origin'],

    'exposed_headers' => ['X-Request-ID'],

    'max_age' => 600,

    'supports_credentials' => true,
];
