<?php
declare(strict_types=1);

return [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => getenv('DB_PORT') ?: '3306',
    'database' => getenv('DB_DATABASE') ?: 'satesehat',
    'username' => getenv('DB_USERNAME') ?: 'root',
    'password' => getenv('DB_PASSWORD') ?: '',
    'ssl' => [
        'enabled' => filter_var(getenv('DB_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'ca' => getenv('DB_SSL_CA') ?: '',
        'cert' => getenv('DB_SSL_CERT') ?: '',
        'key' => getenv('DB_SSL_KEY') ?: '',
    ],
];
