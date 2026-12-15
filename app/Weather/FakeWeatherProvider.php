<?php

namespace App\Weather;

use App\Weather\Data\CurrentWeather;
use App\Weather\Data\DailyForecast;
use App\Weather\Data\Forecast;
use App\Weather\Data\HourlyForecast;
use App\Weather\Data\Location;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

class FakeWeatherProvider implements WeatherProvider
{
    private const array PLACES = [
        ['name' => 'London', 'region' => 'England', 'country' => 'United Kingdom', 'latitude' => 51.50853, 'longitude' => -0.12574],
        ['name' => 'Edinburgh', 'region' => 'Scotland', 'country' => 'United Kingdom', 'latitude' => 55.95206, 'longitude' => -3.19648],
        ['name' => 'Lisbon', 'region' => 'Lisbon', 'country' => 'Portugal', 'latitude' => 38.71667, 'longitude' => -9.13333],
        ['name' => 'New York', 'region' => 'New York', 'country' => 'United States', 'latitude' => 40.71427, 'longitude' => -74.00597],
        ['name' => 'Tokyo', 'region' => 'Tokyo', 'country' => 'Japan', 'latitude' => 35.6895, 'longitude' => 139.69171],
    ];

    private const array HOURS = [
        [Condition::Rain, 7.0, 80], [Condition::Rain, 7.0, 60], [Condition::Cloudy, 6.0, 30],
        [Condition::Cloudy, 6.0, 15], [Condition::Clear, 5.0, 5], [Condition::Clear, 4.0, 5],
        [Condition::Clear, 4.0, 0], [Condition::Clear, 4.0, 0], [Condition::Clear, 3.0, 0],
        [Condition::Cloudy, 3.0, 5], [Condition::Cloudy, 3.0, 10], [Condition::Cloudy, 2.0, 10],
    ];

    private const array DAYS = [
        [Condition::Cloudy, 3.0, 8.0, 20], [Condition::Clear, 1.0, 7.0, 0],
        [Condition::Rain, 5.0, 10.0, 70], [Condition::Rain, 6.0, 11.0, 90],
        [Condition::Cloudy, 4.0, 9.0, 30], [Condition::Clear, 0.0, 6.0, 0],
        [Condition::Snow, -1.0, 3.0, 60], [Condition::Cloudy, 2.0, 6.0, 20],
        [Condition::Clear, 1.0, 7.0, 10], [Condition::Cloudy, 3.0, 8.0, 20],
    ];

    public function __construct(
        #[Config('weather.search_results')] private readonly int $searchResults,
        #[Config('weather.forecast_days')] private readonly int $forecastDays,
        #[Config('weather.forecast_hours')] private readonly int $forecastHours,
    ) {}

    public function search(string $query): array
    {
        $matches = array_filter(
            self::PLACES,
            fn (array $place) => str_contains(mb_strtolower($place['name']), mb_strtolower(trim($query))),
        );

        return array_slice(array_map(fn (array $place) => new Location(...$place), array_values($matches)), 0, $this->searchResults);
    }

    public function forecast(float $latitude, float $longitude): Forecast
    {
        $now = CarbonImmutable::now();

        return new Forecast(
            current: new CurrentWeather(
                observedAt: $now,
                condition: Condition::Rain,
                description: 'Light rain',
                isDay: false,
                temperature: 7.0,
                feelsLike: 4.0,
                humidity: 86,
                dewPoint: 5.0,
                pressure: 1004.0,
                pressureTrend: PressureTrend::Falling,
                windSpeed: 18.0,
                windDirection: 225,
                windGusts: 32.0,
            ),
            hours: array_map(function (int $hour) use ($now) {
                [$condition, $temperature, $chanceOfRain] = self::HOURS[$hour % count(self::HOURS)];

                return new HourlyForecast($now->startOfHour()->addHours($hour), $condition, false, $temperature, $chanceOfRain);
            }, range(0, $this->forecastHours - 1)),
            days: array_map(function (int $day) use ($now) {
                [$condition, $low, $high, $chanceOfRain] = self::DAYS[$day % count(self::DAYS)];
                $date = $now->startOfDay()->addDays($day);

                return new DailyForecast($date, $condition, $high, $low, $chanceOfRain, $date->setTime(8, 1), $date->setTime(15, 51));
            }, range(0, $this->forecastDays - 1)),
        );
    }
}
