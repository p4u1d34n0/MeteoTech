<?php

namespace App\Providers;

use App\Weather\CachedWeatherProvider;
use App\Weather\WeatherProvider;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    private const array POSITIVE_SETTINGS = [
        'WEATHER_SEARCH_RESULTS' => 'weather.search_results',
        'WEATHER_FORECAST_DAYS' => 'weather.forecast_days',
        'WEATHER_FORECAST_HOURS' => 'weather.forecast_hours',
    ];

    public function register(): void
    {
        $this->app->bind(WeatherProvider::class, function ($app) {
            $this->ensureSettingsArePositive();

            return new CachedWeatherProvider(
                provider: $app->make($this->providerClass()),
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
