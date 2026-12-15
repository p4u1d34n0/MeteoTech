<?php

namespace App\Weather;

enum TemperatureUnit: string
{
    case Celsius = 'C';
    case Fahrenheit = 'F';

    public function fromCelsius(float $celsius): float
    {
        return match ($this) {
            self::Celsius => $celsius,
            self::Fahrenheit => $celsius * 9 / 5 + 32,
        };
    }
}
