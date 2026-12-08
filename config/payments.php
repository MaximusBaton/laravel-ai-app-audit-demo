<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payments Driver
    |--------------------------------------------------------------------------
    |
    | "fake" replaces Stripe Checkout with a local payment page that sends a
    | Stripe-style webhook back to the app. "stripe" uses Stripe test mode.
    |
    */

    'driver' => env('PAYMENTS_DRIVER', 'fake'),

    'currency' => 'usd',

    // Prices are in cents.
    'job_post_price' => 4900,

    'credits_pack_price' => 1900,

    'credits_pack_size' => 50,

    'signup_credits' => 5,

    'fake_webhook_url' => env('FAKE_STRIPE_WEBHOOK_URL', 'http://app:8000/stripe/webhook'),

];
