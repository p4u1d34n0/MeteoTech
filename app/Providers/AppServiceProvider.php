<?php

namespace App\Providers;

use App\Weather\CachedWeatherProvider;
use App\Weather\WeatherProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WeatherProvider::class, fn ($app) => new CachedWeatherProvider(
            provider: $app->make($this->providerClass()),
            cache: $app->make(Repository::class),
            seconds: config('weather.cache_seconds'),
        ));
    }

    private function providerClass(): string
    {
        $name = config('weather.provider');

        return config("weather.providers.{$name}")
            ?? throw new InvalidArgumentException("Unknown weather provider [{$name}].");
    }
}
