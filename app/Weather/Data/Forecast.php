<?php

namespace App\Weather\Data;

final readonly class Forecast
{
    /**
     * @param  list<HourlyForecast>  $hours
     * @param  list<DailyForecast>  $days
     */
    public function __construct(
        public CurrentWeather $current,
        public array $hours,
        public array $days,
    ) {}
}
