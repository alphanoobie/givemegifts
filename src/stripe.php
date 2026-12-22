<?php

require_once __DIR__ . '/../vendor/autoload.php';

function stripeClient(): \Stripe\StripeClient
{
    $key = env('STRIPE_SECRET_KEY');

    if ($key === null) {
        throw new RuntimeException('Cannot find STRIPE SECRET KEY');
    }
    ;

    return new \Stripe\StripeClient($key);
}