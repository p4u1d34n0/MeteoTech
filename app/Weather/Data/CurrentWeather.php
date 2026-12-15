<?php

namespace App\Weather\Data;

use App\Weather\Condition;
use App\Weather\PressureTrend;
use Carbon\CarbonImmutable;

final readonly class CurrentWeather
{
    public function __construct(
        public CarbonImmutable $observedAt,
        public Condition $condition,
        public string $description,
        public bool $isDay,
        public float $temperature,
        public float $feelsLike,
        public int $humidity,
        public float $dewPoint,
        public float $pressure,
        public PressureTrend $pressureTrend,
        public float $windSpeed,
        public int $windDirection,
        public float $windGusts,
    ) {}
}
