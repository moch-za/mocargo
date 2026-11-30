<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Deterministic Delay & ETA Thresholds
    |--------------------------------------------------------------------------
    */
    'delay' => [
        'low_max_hours' => (float) env('MOCARGO_DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (float) env('MOCARGO_DELAY_MEDIUM_MAX_HOURS', 24),
        'alert_threshold_hours' => (float) env('MOCARGO_DELAY_ALERT_THRESHOLD_HOURS', 12),
    ],

    /*
    |--------------------------------------------------------------------------
    | External API Integrations
    |--------------------------------------------------------------------------
    */
    'external_apis' => [
        'open_meteo_url' => env('MOCARGO_OPEN_METEO_URL', 'https://api.open-meteo.com/v1/forecast'),
        'nominatim_url' => env('MOCARGO_NOMINATIM_URL', 'https://nominatim.openstreetmap.org/search'),
        'nominatim_user_agent' => env('MOCARGO_NOMINATIM_USER_AGENT', 'MoCargo-Shipment-Tracker/1.0'),
        'timeout_seconds' => (int) env('MOCARGO_EXTERNAL_API_TIMEOUT', 5),
    ],
];
