<?php

return [
    /*
    |--------------------------------------------------------------------------
    | News Aggregation
    |--------------------------------------------------------------------------
    |
    | Provider keys must match Source.key values.
    |
    */

    'sync' => [
        'lookback_hours' => (int) env('NEWS_SYNC_LOOKBACK_HOURS', 24),
        'page_size' => (int) env('NEWS_SYNC_PAGE_SIZE', 50),

        // Provider HTTP settings
        'timeout_seconds' => (int) env('NEWS_PROVIDER_TIMEOUT_SECONDS', 10),
        'retry_times' => (int) env('NEWS_PROVIDER_RETRY_TIMES', 2),
        'retry_sleep_ms' => (int) env('NEWS_PROVIDER_RETRY_SLEEP_MS', 250),

        // If a provider fails repeatedly, skip it until backoff expires
        'failure_backoff_minutes' => (int) env('NEWS_PROVIDER_FAILURE_BACKOFF_MINUTES', 20),
    ],


    'search' => [
        'mysql_min_token_size' => (int) env('NEWS_MYSQL_MIN_TOKEN_SIZE', 3),
    ],

    // Cache TTL for meta endpoints (/meta/sources, /meta/categories, /meta/authors)
    'meta_cache_ttl_seconds' => (int) env('NEWS_META_CACHE_TTL_SECONDS', 600),


'rate_limits' => [
    // Authentication endpoints (register/login): protect against brute-force.
    'auth_per_minute' => (int) env('NEWS_RATE_LIMIT_AUTH_PER_MINUTE', 10),

    // Read endpoints (articles, meta): protect search/listing endpoints.
    'read_per_minute' => (int) env('NEWS_RATE_LIMIT_READ_PER_MINUTE', 60),

    // Write endpoints (preferences): lower rate, tied to user id.
    'write_per_minute' => (int) env('NEWS_RATE_LIMIT_WRITE_PER_MINUTE', 30),
],

    'providers' => [
        'newsapi' => [
            'enabled' => (bool) env('NEWS_NEWSAPI_ENABLED', true),
            'base_url' => env('NEWS_NEWSAPI_BASE_URL', 'https://newsapi.org/v2'),
            'api_key' => env('NEWS_NEWSAPI_KEY'),
        ],

        'guardian' => [
            'enabled' => (bool) env('NEWS_GUARDIAN_ENABLED', true),
            'base_url' => env('NEWS_GUARDIAN_BASE_URL', 'https://content.guardianapis.com'),
            'api_key' => env('NEWS_GUARDIAN_KEY'),
        ],

        'nyt' => [
            'enabled' => (bool) env('NEWS_NYT_ENABLED', true),
            'base_url' => env('NEWS_NYT_BASE_URL', 'https://api.nytimes.com/svc'),
            'api_key' => env('NEWS_NYT_KEY'),
        ],
        /*
        |--------------------------------------------------------------------------
        | Optional provider stubs (uncomment to enable)
        |--------------------------------------------------------------------------
        |
        | Add env vars, uncomment provider registration in App\Providers\AppServiceProvider,
        | then uncomment the config blocks below.
        |
        */

        // 'newscred' => [
        //     'base_url' => env('NEWS_NEWSCRED_BASE_URL', ''),
        //     'api_key' => env('NEWS_NEWSCRED_API_KEY', ''),
        // ],

        // 'opennews' => [
        //     'base_url' => env('NEWS_OPENNEWS_BASE_URL', ''),
        //     'api_key' => env('NEWS_OPENNEWS_API_KEY', ''),
        // ],

        // 'bbc' => [
        //     'rss_url' => env('NEWS_BBC_RSS_URL', 'http://feeds.bbci.co.uk/news/world/rss.xml'),
        // ],


    ],
];
