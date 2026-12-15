<?php

namespace App\Weather\Data;

use App\Weather\Condition;
use Carbon\CarbonImmutable;

final readonly class HourlyForecast
{
    public function __construct(
        public CarbonImmutable $time,
        public Condition $condition,
        public bool $isDay,
        public float $temperature,
        public ?int $chanceOfRain,
    ) {}
}
