<?php

use App\Weather\FakeWeatherProvider;
use App\Weather\OpenMeteoProvider;

return [

    'provider' => env('WEATHER_PROVIDER', 'open-meteo'),

    'providers' => [
        'open-meteo' => OpenMeteoProvider::class,
        'fake' => FakeWeatherProvider::class,
    ],

    'open_meteo' => [
        'search_url' => env('OPEN_METEO_SEARCH_URL', 'https://geocoding-api.open-meteo.com/v1/search'),
        'forecast_url' => env('OPEN_METEO_FORECAST_URL', 'https://api.open-meteo.com/v1/forecast'),
    ],

    'default_location' => [
        'place' => 'London',
        'latitude' => 51.50853,
        'longitude' => -0.12574,
    ],

    'search_results' => (int) env('WEATHER_SEARCH_RESULTS', 5),

    'forecast_days' => (int) env('WEATHER_FORECAST_DAYS', 10),

    'forecast_hours' => (int) env('WEATHER_FORECAST_HOURS', 12),

    'searches_per_minute' => (int) env('WEATHER_SEARCHES_PER_MINUTE', 10),

    'forecasts_per_minute' => (int) env('WEATHER_FORECASTS_PER_MINUTE', 30),

    'cache_seconds' => (int) env('WEATHER_CACHE_SECONDS', 300),

    'poll_seconds' => (int) env('WEATHER_POLL_SECONDS', 60),

];
