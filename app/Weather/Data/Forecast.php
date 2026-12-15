<?php

namespace App\Weather\Data;

final readonly class Forecast
{
    /**
     * @param  list<DailyForecast>  $days
     */
    public function __construct(
        public CurrentWeather $current,
        public array $days,
    ) {}
}
