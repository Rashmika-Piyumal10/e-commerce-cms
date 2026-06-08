<?php

return [
    'root_domain' => env('ROOT_DOMAIN', 'shopwave.local'),

    'ai' => [
        'driver' => env('AI_DRIVER', 'fake'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514'),
        'api_key' => env('ANTHROPIC_API_KEY'),
    ],
];
