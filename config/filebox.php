<?php

return [
    'disk' => env('FILEBOX_DISK', 'local'),
    'root' => env('FILEBOX_ROOT', 'filebox'),
    'gate' => env('FILEBOX_GATE', 'filebox.access'),
    'response_mode' => env('FILEBOX_RESPONSE_MODE', 'inertia'),
    'route_prefix' => env('FILEBOX_ROUTE_PREFIX', 'filebox'),
    'route_middleware' => ['web', 'auth'],
    'retention_days' => 100,
];
