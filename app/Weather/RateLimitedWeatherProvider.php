<?php

namespace App\Weather;

use App\Weather\Data\Forecast;
use Closure;
use Illuminate\Cache\RateLimiter;

class RateLimitedWeatherProvider implements WeatherProvider
{
    private const int WINDOW_SECONDS = 60;

    public function __construct(
        private readonly WeatherProvider $provider,
        private readonly RateLimiter $limiter,
        private readonly string $visitor,
        private readonly int $searchesPerMinute,
        private readonly int $forecastsPerMinute,
    ) {}

    public function search(string $query): array
    {
        $this->allow('searches', $this->searchesPerMinute, fn (int $seconds) => new TooManySearches($seconds));

        return $this->provider->search($query);
    }

    public function forecast(float $latitude, float $longitude): Forecast
    {
        $this->allow('forecasts', $this->forecastsPerMinute, fn (int $seconds) => new WeatherUnavailable(
            "Too many forecast requests. Try again in {$seconds} seconds.",
        ));

        return $this->provider->forecast($latitude, $longitude);
    }

    private function allow(string $kind, int $perMinute, Closure $refusal): void
    {
        $key = "weather:{$kind}:{$this->visitor}";

        if ($this->limiter->tooManyAttempts($key, $perMinute)) {
            throw $refusal($this->limiter->availableIn($key));
        }

        $this->limiter->hit($key, self::WINDOW_SECONDS);
    }
}
