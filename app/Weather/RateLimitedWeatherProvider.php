<?php

namespace App\Weather;

use App\Weather\Data\Forecast;
use Illuminate\Cache\RateLimiter;

class RateLimitedWeatherProvider implements WeatherProvider
{
    private const int WINDOW_SECONDS = 60;

    public function __construct(
        private readonly WeatherProvider $provider,
        private readonly RateLimiter $limiter,
        private readonly string $visitor,
        private readonly int $searchesPerMinute,
    ) {}

    public function search(string $query): array
    {
        $key = 'weather:searches:'.$this->visitor;

        if ($this->limiter->tooManyAttempts($key, $this->searchesPerMinute)) {
            throw new TooManySearches($this->limiter->availableIn($key));
        }

        $this->limiter->hit($key, self::WINDOW_SECONDS);

        return $this->provider->search($query);
    }

    public function forecast(float $latitude, float $longitude): Forecast
    {
        return $this->provider->forecast($latitude, $longitude);
    }
}
