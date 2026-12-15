<?php

namespace App\Weather;

use App\Weather\Data\CurrentWeather;
use App\Weather\Data\DailyForecast;
use App\Weather\Data\Forecast;
use App\Weather\Data\HourlyForecast;
use App\Weather\Data\Location;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use ErrorException;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use TypeError;

class OpenMeteoProvider implements WeatherProvider
{
    private const int TIMEOUT_SECONDS = 5;

    private const array WEATHER_CODES = [
        0 => [Condition::Clear, 'Clear'],
        1 => [Condition::Clear, 'Mainly clear'],
        2 => [Condition::PartlyCloudy, 'Partly cloudy'],
        3 => [Condition::Cloudy, 'Overcast'],
        45 => [Condition::Fog, 'Fog'],
        48 => [Condition::Fog, 'Fog'],
        51 => [Condition::Drizzle, 'Light drizzle'],
        53 => [Condition::Drizzle, 'Drizzle'],
        55 => [Condition::Drizzle, 'Heavy drizzle'],
        56 => [Condition::Drizzle, 'Freezing drizzle'],
        57 => [Condition::Drizzle, 'Freezing drizzle'],
        61 => [Condition::Rain, 'Light rain'],
        63 => [Condition::Rain, 'Rain'],
        65 => [Condition::Rain, 'Heavy rain'],
        66 => [Condition::Rain, 'Freezing rain'],
        67 => [Condition::Rain, 'Freezing rain'],
        71 => [Condition::Snow, 'Light snow'],
        73 => [Condition::Snow, 'Snow'],
        75 => [Condition::Snow, 'Heavy snow'],
        77 => [Condition::Snow, 'Snow grains'],
        80 => [Condition::Rain, 'Light showers'],
        81 => [Condition::Rain, 'Showers'],
        82 => [Condition::Rain, 'Heavy showers'],
        85 => [Condition::Snow, 'Light snow showers'],
        86 => [Condition::Snow, 'Heavy snow showers'],
        95 => [Condition::Thunderstorm, 'Thunderstorm'],
        96 => [Condition::Thunderstorm, 'Thunderstorm with hail'],
        99 => [Condition::Thunderstorm, 'Thunderstorm with hail'],
    ];

    public function __construct(
        #[Config('weather.open_meteo.search_url')] private readonly string $searchUrl,
        #[Config('weather.open_meteo.forecast_url')] private readonly string $forecastUrl,
        #[Config('weather.search_results')] private readonly int $searchResults,
        #[Config('weather.forecast_days')] private readonly int $forecastDays,
        #[Config('weather.forecast_hours')] private readonly int $forecastHours,
    ) {}

    public function search(string $query): array
    {
        $response = $this->get($this->searchUrl, [
            'name' => $query,
            'count' => $this->searchResults,
            'language' => 'en',
        ]);

        return $this->mapped(fn () => array_map(fn (array $place) => new Location(
            name: $place['name'],
            region: $place['admin1'] ?? null,
            country: $place['country'] ?? null,
            latitude: $place['latitude'],
            longitude: $place['longitude'],
        ), $response['results'] ?? []));
    }

    public function forecast(float $latitude, float $longitude): Forecast
    {
        $response = $this->get($this->forecastUrl, [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,apparent_temperature,relative_humidity_2m,dew_point_2m,is_day,weather_code,surface_pressure,wind_speed_10m,wind_direction_10m,wind_gusts_10m',
            'hourly' => 'temperature_2m,precipitation_probability,weather_code,is_day,surface_pressure',
            'daily' => 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,sunrise,sunset',
            'timezone' => 'auto',
            'forecast_days' => $this->forecastDays,
            'forecast_hours' => max($this->forecastHours, PressureTrend::HOURS_AHEAD + 1),
        ]);

        return $this->mapped(fn () => $this->toForecast($response));
    }

    private function toForecast(array $response): Forecast
    {
        $timezone = $response['timezone'];
        $current = $response['current'];
        $hourly = $response['hourly'];
        $daily = $response['daily'];

        [$condition, $description] = $this->weatherCode($current['weather_code']);

        return new Forecast(
            current: new CurrentWeather(
                observedAt: CarbonImmutable::parse($current['time'], $timezone),
                condition: $condition,
                description: $description,
                isDay: (bool) $current['is_day'],
                temperature: $current['temperature_2m'],
                feelsLike: $current['apparent_temperature'],
                humidity: $current['relative_humidity_2m'],
                dewPoint: $current['dew_point_2m'],
                pressure: $current['surface_pressure'],
                pressureTrend: PressureTrend::between(
                    $current['surface_pressure'],
                    $hourly['surface_pressure'][PressureTrend::HOURS_AHEAD],
                ),
                windSpeed: $current['wind_speed_10m'],
                windDirection: $current['wind_direction_10m'],
                windGusts: $current['wind_gusts_10m'],
            ),
            hours: array_map(fn (int $hour) => new HourlyForecast(
                time: CarbonImmutable::parse($hourly['time'][$hour], $timezone),
                condition: $this->weatherCode($hourly['weather_code'][$hour])[0],
                isDay: (bool) $hourly['is_day'][$hour],
                temperature: $hourly['temperature_2m'][$hour],
                chanceOfRain: $hourly['precipitation_probability'][$hour],
            ), range(0, $this->forecastHours - 1)),
            days: array_map(fn (int $day) => new DailyForecast(
                date: CarbonImmutable::parse($daily['time'][$day], $timezone),
                condition: $this->weatherCode($daily['weather_code'][$day])[0],
                high: $daily['temperature_2m_max'][$day],
                low: $daily['temperature_2m_min'][$day],
                chanceOfRain: $daily['precipitation_probability_max'][$day],
                sunrise: CarbonImmutable::parse($daily['sunrise'][$day], $timezone),
                sunset: CarbonImmutable::parse($daily['sunset'][$day], $timezone),
            ), array_keys($daily['time'])),
        );
    }

    private function mapped(callable $map): mixed
    {
        try {
            return $map();
        } catch (ErrorException|TypeError|InvalidFormatException $e) {
            throw new WeatherUnavailable('Open-Meteo returned data in an unexpected shape.', previous: $e);
        }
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

    /**
     * @return array{Condition, string}
     */
    private function weatherCode(int $code): array
    {
        if (! isset(self::WEATHER_CODES[$code])) {
            Log::warning('Unknown Open-Meteo weather code', ['code' => $code]);

            return [Condition::Unknown, Condition::Unknown->label()];
        }

        return self::WEATHER_CODES[$code];
    }
}
