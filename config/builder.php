<?php

return [
    'ai' => [
        // auto = use the API when a key exists, otherwise build from facts only.
        'driver' => env('AI_DRIVER', 'auto'),
        'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
        'key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('AI_TIMEOUT', 60),
    ],

    'search' => [
        // Optional keyed provider. Without it we fall back to DuckDuckGo lite.
        'brave_key' => env('BRAVE_SEARCH_API_KEY'),
        'endpoint' => env('SEARCH_ENDPOINT', 'https://lite.duckduckgo.com/lite/'),
        'timeout' => (int) env('SEARCH_TIMEOUT', 20),
    ],

    'scrape' => [
        'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124 Safari/537.36',
        'timeout' => (int) env('SCRAPE_TIMEOUT', 20),
        'max_bytes' => 2_000_000,
        'max_text' => 40_000,
        'blocked_hosts' => [
            'instagram.com', 'facebook.com', 'fb.com', 'tiktok.com', 'x.com', 'twitter.com',
            'linkedin.com', 'pinterest.com', 'threads.net', 'youtube.com', 'google.com',
            'goo.gl', 'maps.app.goo.gl',
        ],
    ],

    'uploads' => [
        'max_kb' => 12_288,
        'mimes' => 'pdf,jpg,jpeg,png,webp,gif,txt,csv',
    ],
];
