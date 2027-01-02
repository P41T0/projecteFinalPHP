<?php

return [
    'clamav' => [
        'host' => env('CLAMAV_HOST'),
        'port' => (int) env('CLAMAV_PORT', 3310),
    ],
    'otel' => [
        'endpoint' => env('OTEL_EXPORTER_OTLP_ENDPOINT'),
    ],
];
