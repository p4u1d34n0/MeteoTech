<?php

namespace App\Weather;

enum CompassPoint: string
{
    case North = 'N';
    case NorthEast = 'NE';
    case East = 'E';
    case SouthEast = 'SE';
    case South = 'S';
    case SouthWest = 'SW';
    case West = 'W';
    case NorthWest = 'NW';

    private const float DEGREES_PER_POINT = 45.0;

    public static function fromDegrees(int $degrees): self
    {
        return self::cases()[(int) round($degrees / self::DEGREES_PER_POINT) % count(self::cases())];
    }

    public function label(): string
    {
        return match ($this) {
            self::North => 'North',
            self::NorthEast => 'North-east',
            self::East => 'East',
            self::SouthEast => 'South-east',
            self::South => 'South',
            self::SouthWest => 'South-west',
            self::West => 'West',
            self::NorthWest => 'North-west',
        };
    }
}
