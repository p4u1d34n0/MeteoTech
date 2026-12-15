<?php

namespace App\Weather\Data;

use App\Weather\Condition;
use Carbon\CarbonImmutable;

final readonly class DailyForecast
{
    public function __construct(
        public CarbonImmutable $date,
        public Condition $condition,
        public float $high,
        public float $low,
        public ?int $chanceOfRain,
        public CarbonImmutable $sunrise,
        public CarbonImmutable $sunset,
    ) {}
}
