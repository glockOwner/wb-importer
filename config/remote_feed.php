<?php

return [
    'source_url' => rtrim(env('REMOTE_FEED_URL', 'http://109.73.206.144:6969'), '/'),
    'fallback_key' => env('REMOTE_FEED_KEY', ''),
    'provider_code' => env('REMOTE_FEED_PROVIDER', 'demo'),
    'auth_precedence' => array_values(array_filter(array_map(
        static fn (string $item): string => trim($item),
        explode(',', (string) env('REMOTE_FEED_AUTH_ORDER', 'api-key,bearer,login-password')),
    ))),
    'page_size' => (int) env('REMOTE_FEED_PAGE_SIZE', 500),
    'retry_count' => (int) env('REMOTE_FEED_RETRY_COUNT', 5),
    'retry_pause_ms' => (int) env('REMOTE_FEED_RETRY_PAUSE_MS', 1000),
    'import_since' => env('IMPORT_RANGE_START', '2020-01-01'),
    'import_until' => env('IMPORT_RANGE_END', '2030-12-31'),
    'cron_hour_morning' => (int) env('IMPORT_CRON_HOUR_MORNING', 9),
    'cron_hour_evening' => (int) env('IMPORT_CRON_HOUR_EVENING', 21),
];
