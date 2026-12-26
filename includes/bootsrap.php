<?php
require_once __DIR__.'/../vendor/autoload.php';
date_default_timezone_set("Australia/Adelaide");
session_set_cookie_params(
    [
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS'])
    ]
);
ini_set('session.use_strict_mode', 1);
ini_set('display_errors', '1');
error_reporting(E_ALL);
ini_set('error_log', __DIR__ . '/../logs/php-error.log');
session_start();

// require_once __DIR__.'/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/config.php';
require_once __DIR__.'/uploads.php';


ini_set('display_errors', 1);
error_reporting(E_ALL);

