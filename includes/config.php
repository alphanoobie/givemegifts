<?php

const BASE_URL = 'http://localhost:8000';

function guestUrl(string $token): string
{
    return BASE_URL . '/guest.php?t=' . urlencode($token);
}
;

const MIN_CONTRIBUTION_CENTS = 500;      // $5.00
const MAX_CONTRIBUTION_CENTS = 500000;   // $5,000.00

function env(string $key, ?string $default = null)
{
    static $vars = null;
    if ($vars === null) {
        $file = __DIR__ . '/../.env';
        $vars = is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW) ?: []) : [];
    }
    ;
    $value = $vars[$key] ?? getenv($key);

    return ($value === false || $value === null) ? $default : (string) $value;
}