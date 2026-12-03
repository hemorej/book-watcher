<?php

use App\Support\SentryScrubber;

// Error reporting through the Sentry SDK (Better Stack accepts its protocol).
// Only the settings that differ from the package defaults. An empty DSN disables it.
return [
    'dsn' => env('SENTRY_DSN'),
    'environment' => env('SENTRY_ENVIRONMENT'),

    // Errors only for now.
    'traces_sample_rate' => 0.0,
    // Logs are shipped by Vector, not by the SDK.
    'enable_logs' => false,
    'send_default_pii' => false,
    'max_request_body_size' => 'none',

    // Removes email addresses and SQL values from error messages. An array
    // callable (not a closure) so that `config:cache` still works.
    'before_send' => [SentryScrubber::class, 'beforeSend'],

    'breadcrumbs' => [
        // Log context can include the notification recipient.
        'logs' => false,
        'sql_bindings' => false,
    ],
];
