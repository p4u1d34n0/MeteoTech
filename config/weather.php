<?php

return [

    'open_meteo' => [
        'search_url' => env('OPEN_METEO_SEARCH_URL', 'https://geocoding-api.open-meteo.com/v1/search'),
        'forecast_url' => env('OPEN_METEO_FORECAST_URL', 'https://api.open-meteo.com/v1/forecast'),
    ],

];
