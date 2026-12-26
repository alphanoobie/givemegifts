<?php
namespace App;

use RuntimeException;
use Stripe\StripeClient;

final class Payments
{
    public static function client(): StripeClient
    {
        $key = Config::get('stripe.secret');

        // This course runs on test keys only
        if ($key === null || !str_starts_with($key, 'sk_test_')) {
            throw new RuntimeException('STRIPE_SECRET_KEY is missing or is not a test key.');
        }
        return new StripeClient($key);
    }
}