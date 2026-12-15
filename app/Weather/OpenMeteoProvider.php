<?php

namespace App\Weather;

use App\Weather\Data\CurrentWeather;
use App\Weather\Data\DailyForecast;
use App\Weather\Data\Forecast;
use App\Weather\Data\Location;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class OpenMeteoProvider implements WeatherProvider
{
    private const int MAX_SEARCH_RESULTS = 5;

    private const int FORECAST_DAYS = 7;

    private const int TIMEOUT_SECONDS = 5;

    public function __construct(
        #[Config('weather.open_meteo.search_url')] private readonly string $searchUrl,
        #[Config('weather.open_meteo.forecast_url')] private readonly string $forecastUrl,
    ) {}

    public function search(string $query): array
    {
        $response = $this->get($this->searchUrl, [
            'name' => $query,
            'count' => self::MAX_SEARCH_RESULTS,
            'language' => 'en',
        ]);

        return array_map(fn (array $place) => new Location(
            name: $place['name'],
            region: $place['admin1'] ?? null,
            country: $place['country'] ?? null,
            latitude: $place['latitude'],
            longitude: $place['longitude'],
        ), $response['results'] ?? []);
    }

    public function forecast(float $latitude, float $longitude): Forecast
    {
        $response = $this->get($this->forecastUrl, [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,apparent_temperature,relative_humidity_2m,wind_speed_10m,weather_code',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max',
            'timezone' => 'auto',
            'forecast_days' => self::FORECAST_DAYS,
        ]);

        $timezone = $response['timezone'];
        $current = $response['current'];
        $daily = $response['daily'];

        return new Forecast(
            current: new CurrentWeather(
                observedAt: CarbonImmutable::parse($current['time'], $timezone),
                condition: $this->condition($current['weather_code']),
                temperature: $current['temperature_2m'],
                feelsLike: $current['apparent_temperature'],
                humidity: $current['relative_humidity_2m'],
                windSpeed: $current['wind_speed_10m'],
            ),
            days: array_map(fn (int $day) => new DailyForecast(
                date: CarbonImmutable::parse($daily['time'][$day], $timezone),
                condition: $this->condition($daily['weather_code'][$day]),
                high: $daily['temperature_2m_max'][$day],
                low: $daily['temperature_2m_min'][$day],
                chanceOfRain: $daily['precipitation_probability_max'][$day],
            ), array_keys($daily['time'])),
        );
    }

    private function get(string $url, array $query): array
    {
        try {
            return Http::timeout(self::TIMEOUT_SECONDS)->get($url, $query)->throw()->json()
                ?? throw new WeatherUnavailable('Open-Meteo returned an empty response.');
        } catch (ConnectionException|RequestException $e) {
            throw new WeatherUnavailable('Open-Meteo request failed.', previous: $e);
        }
    }

    private function condition(int $wmoCode): Condition
    {
        return match ($wmoCode) {
            0 => Condition::Clear,
            1, 2 => Condition::PartlyCloudy,
            3 => Condition::Cloudy,
            45, 48 => Condition::Fog,
            51, 53, 55, 56, 57 => Condition::Drizzle,
            61, 63, 65, 66, 67, 80, 81, 82 => Condition::Rain,
            71, 73, 75, 77, 85, 86 => Condition::Snow,
            95, 96, 99 => Condition::Thunderstorm,
            default => throw new WeatherUnavailable("Unknown Open-Meteo weather code: {$wmoCode}"),
        };
    }
}
