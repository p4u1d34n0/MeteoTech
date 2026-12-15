<?php

namespace App\Providers;

use App\Weather\CachedWeatherProvider;
use App\Weather\RateLimitedWeatherProvider;
use App\Weather\WeatherProvider;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    private const array POSITIVE_SETTINGS = [
        'WEATHER_SEARCH_RESULTS' => 'weather.search_results',
        'WEATHER_FORECAST_DAYS' => 'weather.forecast_days',
        'WEATHER_FORECAST_HOURS' => 'weather.forecast_hours',
        'WEATHER_SEARCHES_PER_MINUTE' => 'weather.searches_per_minute',
        'WEATHER_FORECASTS_PER_MINUTE' => 'weather.forecasts_per_minute',
    ];

    public function register(): void
    {
        $this->app->bind(WeatherProvider::class, function ($app) {
            $this->ensureSettingsArePositive();

            return new CachedWeatherProvider(
                provider: new RateLimitedWeatherProvider(
                    provider: $app->make($this->providerClass()),
                    limiter: $app->make(RateLimiter::class),
                    visitor: $app->make('request')->ip() ?? 'unknown',
                    searchesPerMinute: config('weather.searches_per_minute'),
                    forecastsPerMinute: config('weather.forecasts_per_minute'),
                ),
                cache: $app->make('cache.store'),
                seconds: config('weather.cache_seconds'),
            );
        });
    }

    private function ensureSettingsArePositive(): void
    {
        foreach (self::POSITIVE_SETTINGS as $variable => $key) {
            if (config($key) < 1) {
                throw new InvalidArgumentException("{$variable} must be at least 1.");
            }
        }
    }

    private function providerClass(): string
    {
        $name = config('weather.provider');

        return config("weather.providers.{$name}")
            ?? throw new InvalidArgumentException("Unknown weather provider [{$name}].");
    }
}
