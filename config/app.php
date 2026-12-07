<?php
declare(strict_types=1);

/**
 * Local XAMPP defaults.
 * Dual local+live settings live in config/app.local.php (auto-detected by host).
 * See config/app.local.example.php.
 * Environment variables override for cloud deployments (Render, etc.)
 */
return [
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => (int) (getenv('DB_PORT') ?: 3306),
        'name' => getenv('DB_NAME') ?: 'dasw',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
        'ssl_mode' => getenv('DB_SSL_MODE') ?: '',
        'ssl_ca' => getenv('DB_SSL_CA') ?: '',
    ],
    'app_name' => 'DASW',
    // Local XAMPP folder. Online subdomain root → use '' (empty string).
    'base_path' => getenv('BASE_PATH') ?: '/DASW',
    // Ask Warlen: groq (free, InfinityFree-friendly) or openai
    'chat_provider' => getenv('CHAT_PROVIDER') ?: 'groq',
    'chat_api_key' => getenv('CHAT_API_KEY') ?: '',
    'chat_model' => getenv('CHAT_MODEL') ?: 'openai/gpt-oss-20b',
];
