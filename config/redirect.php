<?php

return [
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', env('REDIRECT_TRUSTED_PROXIES', ''))))),
    'ipinfo_token' => env('IPINFO_TOKEN'),
    'ipinfo_fallback_token' => env('IPINFO_FALLBACK_TOKEN'),
    'ipinfo_plan' => env('IPINFO_PLAN', 'max'),
    'mmdb_path' => env('GEOLITE2_COUNTRY_PATH', resource_path('GeoLite2-Country.mmdb')),
    'profile_ttl_hours' => 24,
    'failure_ttl_seconds' => 60,
];
