<?php
date_default_timezone_set("Australia/Adelaide");
session_start();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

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