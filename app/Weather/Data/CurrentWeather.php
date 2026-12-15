<?php

namespace App\Weather\Data;

use App\Weather\Condition;
use Carbon\CarbonImmutable;

final readonly class CurrentWeather
{
    public function __construct(
        public CarbonImmutable $observedAt,
        public Condition $condition,
        public float $temperature,
        public float $feelsLike,
        public int $humidity,
        public float $windSpeed,
    ) {}
}
