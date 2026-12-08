<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Driver
    |--------------------------------------------------------------------------
    |
    | "fake" runs fully offline and returns deterministic answers, so the app
    | works without an API key. "anthropic" calls the Claude API.
    |
    */

    'driver' => env('AI_DRIVER', 'fake'),

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
        'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 2048),
    ],

];
