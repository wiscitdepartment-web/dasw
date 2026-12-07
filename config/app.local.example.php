<?php
declare(strict_types=1);

/**
 * Copy this file to: config/app.local.php
 * (app.local.php is gitignored — do not commit passwords)
 *
 * Put BOTH local XAMPP and live InfinityFree settings in one file.
 * The app picks which block to use from the URL host (auto).
 *
 * InfinityFree MySQL (from hPanel → MySQL Databases):
 * - host: sqlXXX.infinityfree.com  (never localhost on live)
 * - user: usually if0_XXXXX
 * - name: if0_XXXXX_dasw
 * - pass: your MySQL password
 *
 * Note: Free hosts usually block connecting to live MySQL from your PC.
 * Local uses XAMPP MySQL; live uses InfinityFree MySQL — separate data.
 */
return [
    // 'auto' | 'local' | 'live'
    'env' => 'auto',

    'local' => [
        'db' => [
            'host' => '127.0.0.1',
            'name' => 'dasw',
            'user' => 'root',
            'pass' => '',
            'charset' => 'utf8mb4',
            'port' => 3306,
        ],
        'app_name' => 'DASW',
        'base_path' => '/DASW',
        // Ask Warlen (company profile). Free Groq key: https://console.groq.com/keys
        // Works on InfinityFree via HTTPS. Leave chat_api_key empty → “Chat unavailable”.
        'chat_provider' => 'groq',
        'chat_api_key' => '',
        'chat_model' => 'openai/gpt-oss-20b',
    ],

    'live' => [
        'db' => [
            'host' => 'sqlXXX.infinityfree.com',
            'name' => 'if0_42946262_dasw',
            'user' => 'if0_42946262',
            'pass' => 'YOUR_MYSQL_PASSWORD',
            'charset' => 'utf8mb4',
            'port' => 3306,
        ],
        'app_name' => 'DASW',
        'base_path' => '',
        'chat_provider' => 'groq',
        'chat_api_key' => '',
        'chat_model' => 'openai/gpt-oss-20b',
    ],
];
