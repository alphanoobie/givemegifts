<?php

namespace App;

final class Money
{
    public static function format(int $cent): string
    {
        return number_format($cent / 100, 2, '.', '');

    }
    public static function toInput(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    public static function percent(int $raisedCents, int $goalCents): int
    {
        if ($goalCents <= 0) {
            return 0;
        }
        return intdiv($raisedCents * 100, $goalCents);
    }

    public static function toCents(string $input): ?int
    {
        $input = trim($input);
        if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/D', $input)) {
            return null;                                   // not a valid amount
        }
        [$dollars, $cents] = array_pad(explode('.', $input, 2), 2, '');
        return (int) $dollars * 100 + (int) str_pad($cents, 2, '0');
    }

}