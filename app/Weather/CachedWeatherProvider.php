<?php

namespace App\Weather;

use App\Weather\Data\Forecast;
use Illuminate\Cache\Repository;

class CachedWeatherProvider implements WeatherProvider
{
    private const int COORDINATE_DECIMALS = 2;

    private const int STALE_MULTIPLIER = 2;

    private const int REFRESH_LOCK_SECONDS = 10;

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
        $latitude = round($latitude, self::COORDINATE_DECIMALS);
        $longitude = round($longitude, self::COORDINATE_DECIMALS);
        $key = "weather:forecast:{$latitude},{$longitude}";

        return $this->cache->flexible(
            $key,
            [$this->seconds, $this->seconds * self::STALE_MULTIPLIER],
            fn () => $this->provider->forecast($latitude, $longitude),
            lock: ['seconds' => self::REFRESH_LOCK_SECONDS],
        );
    }
}
