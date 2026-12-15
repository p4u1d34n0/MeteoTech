<?php

namespace App\Weather;

use App\Weather\Data\Forecast;
use App\Weather\Data\Location;

interface WeatherProvider
{
    /**
     * @return list<Location>
     *
     * @throws WeatherUnavailable
     */
    public function search(string $query): array;

    /**
     * @throws WeatherUnavailable
     */
    public function forecast(float $latitude, float $longitude): Forecast;
}
