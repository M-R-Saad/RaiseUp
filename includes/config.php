<?php
/**
 * Application configuration.
 *
 * Defaults work out of the box with XAMPP / WAMP (MySQL on localhost, user "root", no password).
 * To override them, either:
 *   - copy config.local.example.php to config.local.php (git-ignored) and edit it, or
 *   - set environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, APP_URL).
 */

$config = [
    'app_name' => 'RaiseUp',
    'tagline'  => 'Empowering dreams, together.',

    // Leave empty to auto-detect (works in a sub-folder like http://localhost/RaiseUp/).
    'base_url' => getenv('APP_URL') ?: '',

    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'port'    => getenv('DB_PORT') ?: '3306',
        'name'    => getenv('DB_NAME') ?: 'raiseupdb',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'uploads' => [
        'max_bytes' => 5 * 1024 * 1024,
        'types'     => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'],
    ],

    'currencies' => ['$' => 'USD', '€' => 'EUR', '£' => 'GBP', '৳' => 'BDT'],
];

$local = __DIR__ . '/../config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
