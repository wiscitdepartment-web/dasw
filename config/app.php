<?php
declare(strict_types=1);

/**
 * Local XAMPP defaults.
 * Dual local+live settings live in config/app.local.php (auto-detected by host).
 * See config/app.local.example.php.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'dasw',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app_name' => 'DASW',
    // Local XAMPP folder. Online subdomain root → use '' (empty string).
    'base_path' => '/DASW',
    // Ask Warlen: groq (free, InfinityFree-friendly) or openai
    'chat_provider' => 'groq',
    'chat_api_key' => '',
    'chat_model' => 'openai/gpt-oss-20b',
];
