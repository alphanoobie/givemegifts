<?php
use App\Config;

return [
    'app' => [
        'url'      => rtrim(Config::env('APP_URL', 'http://localhost:8000'), '/'),
        'debug'    => Config::env('APP_DEBUG', '0') === '1',
        'timezone' => 'Australia/Adelaide',
    ],
    'db' => [
        'host' => Config::env('DB_HOST', '127.0.0.1'),
        'name' => Config::env('DB_NAME', 'givemegifts'),
        'user' => Config::env('DB_USER', 'root'),
        'pass' => Config::env('DB_PASS', ''),
    ],
    'mail' => [
        'host'      => Config::env('MAIL_HOST', 'localhost'),
        'port'      => (int) Config::env('MAIL_PORT', '1025'),
        'from'      => Config::env('MAIL_FROM', 'no-reply@givemegifts.test'),
        'from_name' => Config::env('MAIL_FROM_NAME', 'Give Me Gifts'),
    ],
    'stripe' => [
        'secret'  => Config::env('STRIPE_SECRET_KEY'),
        'webhook' => Config::env('STRIPE_WEBHOOK_SECRET'),
    ],
    'limits' => [
        'min_contribution_cents' => 500,
        'max_contribution_cents' => 500000,
        'max_invites_per_send'   => 50,
        'max_invites_per_day'    => 100,
    ],
];