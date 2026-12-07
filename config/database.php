<?php
// Konfigurasi database & aplikasi
// Sesuaikan dengan environment (Laragon / VPS)

return [
    'db' => [
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('DB_PORT') ?: '3306',
        'name'     => getenv('DB_NAME') ?: 'pos_saas',
        'user'     => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset'  => 'utf8mb4',
    ],
    'app' => [
        'name'      => 'KopiPOS SaaS',
        'base_url'  => getenv('APP_URL') ?: '',
        'env'       => getenv('APP_ENV') ?: 'local',
        'debug'     => (getenv('APP_DEBUG') ?: 'true') === 'true',
        'timezone'  => 'Asia/Jakarta',
        'session_name' => 'POSSAAS_SESSID',
        'login_max_attempts' => 5,
        'login_lockout_seconds' => 300,
    ],
    'trial' => [
        'days' => 14,
        'plan_code' => 'advance',
    ],
];
