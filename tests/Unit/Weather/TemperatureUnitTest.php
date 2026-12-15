<?php

namespace Tests\Unit\Weather;

use App\Weather\TemperatureUnit;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TemperatureUnitTest extends TestCase
{
    #[DataProvider('temperatures')]
    public function test_fahrenheit_converts_from_celsius(float $celsius, float $fahrenheit): void
    {
        $this->assertSame($fahrenheit, TemperatureUnit::Fahrenheit->fromCelsius($celsius));
    }

    public static function temperatures(): array
    {
        return [
            'freezing' => [0.0, 32.0],
            'boiling' => [100.0, 212.0],
            'where the scales meet' => [-40.0, -40.0],
        ];
    }

    public function test_celsius_is_left_as_it_is(): void
    {
        $this->assertSame(13.6, TemperatureUnit::Celsius->fromCelsius(13.6));
    }
}
