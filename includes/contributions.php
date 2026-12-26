<?php
use App\Config;

function validate_contribution(array $input): array
{
    $field = static fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

    $old = [
        'guest_name' => $field('guest_name'),
        'guest_email' => strtolower($field('guest_email')),
        'message' => $field('message'),
        'amount' => $field('amount')
    ];

    $errors = [];

    if ($old['guest_name'] === '' || mb_strlen($old['guest_name']) > 100) {
        $errors[] = 'Your name is required (Max 100 characters).';
    }
    ;

    if (mb_strlen($old['guest_email']) > 255 || filter_var($old['guest_email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors[] = 'Enter a valid email.';
    }
    ;

    if (mb_strlen($old['message']) > 500) {
        $errors[] = 'Your message is too long (Max 500 characters).';
    }
    ;

    $minCents = (int) Config::get('limits.min_contribution_cents');
    $maxCents = (int) Config::get('limits.max_contribution_cents');

    $cents = moneyToCents($old['amount']);
    $min = '$' . number_format($minCents / 100, 2);
    $max = '$' . number_format($maxCents / 100, 2);

    if ($cents === null) {
        $errors[] = 'Enter an amount';
    } elseif ($cents < $minCents) {
        $errors[] = "The minimum contribution is $min";
    } elseif ($cents > $maxCents) {
        $errors[] = "The maximum contribution is $max";
    }
    ;

    $clean = $errors ? null : [
        'name' => $old['guest_name'],
        'email' => $old['guest_email'],
        'message' => $old['message'] === '' ? null : $old['message'],
        'amount_cents' => $cents,
    ];

    return ['errors' => $errors, 'old' => $old, 'clean' => $clean];
}