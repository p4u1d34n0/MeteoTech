<?php

use App\Weather\OpenMeteoProvider;

return [

    'provider' => env('WEATHER_PROVIDER', 'open-meteo'),

    'providers' => [
        'open-meteo' => OpenMeteoProvider::class,
    ],

    'open_meteo' => [
        'search_url' => env('OPEN_METEO_SEARCH_URL', 'https://geocoding-api.open-meteo.com/v1/search'),
        'forecast_url' => env('OPEN_METEO_FORECAST_URL', 'https://api.open-meteo.com/v1/forecast'),
    ],

    'cache_seconds' => (int) env('WEATHER_CACHE_SECONDS', 300),

];
