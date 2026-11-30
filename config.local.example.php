<?php
/**
 * Copy this file to config.local.php and adjust the values for your machine.
 * config.local.php is git-ignored, so your credentials never get committed.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => '3306',      // XAMPP sometimes uses 3307/3308 if 3306 is taken
        'name' => 'raiseupdb',
        'user' => 'root',
        'pass' => '',
    ],
    // 'base_url' => '/RaiseUp',   // only needed if auto-detection gets it wrong
];
