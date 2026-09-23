<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/helpers.php';

$base = rtrim((string) (app_config()['base_path'] ?? ''), '/');
$prefix = $base === '' ? '' : $base;

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: no-cache');

echo json_encode([
    'name' => 'DASW — Daily Advance & Scope of Work',
    'short_name' => 'DASW',
    'description' => 'Daily Advance Report, attendance, and Advance vs Daily SOW matching.',
    'start_url' => $prefix . '/login.php',
    'scope' => ($prefix === '' ? '/' : $prefix . '/'),
    'display' => 'standalone',
    'orientation' => 'portrait-primary',
    'background_color' => '#f5f5f4',
    'theme_color' => '#1e3a8a',
    'lang' => 'en',
    'icons' => [
        [
            'src' => $prefix . '/assets/icons/icon-192.png',
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => $prefix . '/assets/icons/icon-512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src' => $prefix . '/assets/icons/icon-192.png',
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ],
        [
            'src' => $prefix . '/assets/icons/icon-512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'maskable',
        ],
    ],
], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
