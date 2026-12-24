<?php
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

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/config.php';
require_once __DIR__.'/uploads.php';

function formatMoney(int $cent): string
{
    return number_format($cent / 100, 2, '.', '');
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

function centsToInput(int $cents): string
{
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

function fundedPercent(int $raisedCents, int $goalCents): int
{
    if ($goalCents <= 0) {
        return 0;
    }
    return intdiv($raisedCents * 100, $goalCents);
}

function moneyToCents(string $input): ?int
{
    $input = trim($input);
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $input)) {
        return null;                                   // not a valid amount
    }
    [$dollars, $cents] = array_pad(explode('.', $input, 2), 2, '');
    return (int) $dollars * 100 + (int) str_pad($cents, 2, '0');
}