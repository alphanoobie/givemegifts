<?php
// temporary shim, deleted at the end of Stage 4
function stripeClient(): \Stripe\StripeClient
{
    return \App\Payments::client();
}