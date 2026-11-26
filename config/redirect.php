<?php

return [
    'enabled' => env('REDIRECT_ENABLED', false),
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', env('REDIRECT_TRUSTED_PROXIES', ''))))),
    'entry_hosts' => array_filter(array_map('trim', explode(',', env('REDIRECT_ENTRY_HOSTS', '')))),
    'ipinfo_token' => env('IPINFO_TOKEN'),
    'ipinfo_plan' => env('IPINFO_PLAN', 'lite'),
    'mmdb_path' => env('GEOLITE2_COUNTRY_PATH', storage_path('app/GeoLite2-Country.mmdb')),
    'profile_ttl_hours' => 24,
    'failure_ttl_seconds' => 60,
];
