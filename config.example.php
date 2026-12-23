<?php
/**
 * Prakash Digital X-Ray & Ultrasound
 * Configuration Template (copy to config.php or use /install/ wizard)
 */

return [
    'app_name' => 'Prakash Digital X-Ray & Ultrasound',
    'base_url' => 'http://localhost/Prakash-Diagnostic-Website', // No trailing slash; supports subdirectories
    'timezone' => 'Asia/Kolkata',
    'debug' => false,

    'db' => [
        'host' => 'localhost',
        'port' => '3306',
        'name' => 'prakash_diagnostic',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],

    'security' => [
        'session_name' => 'PRX_SESSID',
        'session_lifetime' => 7200, // 2 hours
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
        'report_max_attempts' => 5,
        'report_lockout_minutes' => 15,
    ],

    'uploads' => [
        'max_size_bytes' => 5 * 1024 * 1024, // 5 MB
    ],
];
