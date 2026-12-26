<?php
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatMoney(int $cents): string   { return \App\Money::format($cents); }
function moneyToCents(string $s): ?int     { return \App\Money::toCents($s); }
function centsToInput(int $cents): string  { return \App\Money::toInput($cents); }
function fundedPercent(int $r, int $g): int { return \App\Money::percent($r, $g); }

function redirect(string $to, int $status = 302): never
{
    header('Location: ' . $to, true, $status);
    exit;
}

function render(string $template, array $data = [], int $status = 200): void
{
    \App\View::render($template, $data, $status);
}

function abort(int $status): never
{
    \App\View::render('errors/' . $status, ['pageTitle' => 'Error ' . $status], $status);
    exit;
}

function env(string $k, ?string $d = null): ?string
{
    return \App\Config::env($k, $d);
}

function guestUrl(string $token): string
{
    return \App\Config::get('app.url') . '/guest.php?t=' . urlencode($token);
}