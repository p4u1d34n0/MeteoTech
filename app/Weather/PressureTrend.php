<?php

namespace App\Weather;

enum PressureTrend: string
{
    case Rising = 'rising';
    case Falling = 'falling';
    case Steady = 'steady';

    public const int HOURS_AHEAD = 3;

    private const float THRESHOLD_HPA = 1.0;

    public static function between(float $now, float $later): self
    {
        $change = $later - $now;

        return match (true) {
            $change >= self::THRESHOLD_HPA => self::Rising,
            $change <= -self::THRESHOLD_HPA => self::Falling,
            default => self::Steady,
        };
    }
}
