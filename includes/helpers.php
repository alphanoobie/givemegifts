<?php

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function formatMoney(int $cent): string
{
    return number_format($cent / 100, 2, '.', '');
}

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