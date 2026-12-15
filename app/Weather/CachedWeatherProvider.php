<?php

namespace App\Weather;

use App\Weather\Data\Forecast;
use Illuminate\Contracts\Cache\Repository;

class CachedWeatherProvider implements WeatherProvider
{
    private const int COORDINATE_DECIMALS = 4;

    public function __construct(
        private readonly WeatherProvider $provider,
        private readonly Repository $cache,
        private readonly int $seconds,
    ) {}

    public function search(string $query): array
    {
        $key = 'weather:search:'.mb_strtolower(trim($query));

        return $this->cache->remember($key, $this->seconds, fn () => $this->provider->search($query));
    }

    public function forecast(float $latitude, float $longitude): Forecast
    {
        $key = 'weather:forecast:'.round($latitude, self::COORDINATE_DECIMALS).','.round($longitude, self::COORDINATE_DECIMALS);

        return $this->cache->remember($key, $this->seconds, fn () => $this->provider->forecast($latitude, $longitude));
    }
}
