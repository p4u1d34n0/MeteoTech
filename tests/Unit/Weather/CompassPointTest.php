<?php

namespace Tests\Unit\Weather;

use App\Weather\CompassPoint;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CompassPointTest extends TestCase
{
    #[DataProvider('directions')]
    public function test_each_point_covers_the_45_degrees_centred_on_it(int $degrees, CompassPoint $expected): void
    {
        $this->assertSame($expected, CompassPoint::fromDegrees($degrees));
    }

    public static function directions(): array
    {
        return [
            '0° is North' => [0, CompassPoint::North],
            '22° is still North' => [22, CompassPoint::North],
            '23° is North-east' => [23, CompassPoint::NorthEast],
            '225° is South-west' => [225, CompassPoint::SouthWest],
            '337° is North-west' => [337, CompassPoint::NorthWest],
            '338° is North again' => [338, CompassPoint::North],
            '360° wraps to North' => [360, CompassPoint::North],
        ];
    }

    public function test_labels_read_as_words(): void
    {
        $this->assertSame('South-west', CompassPoint::SouthWest->label());
        $this->assertSame('North', CompassPoint::North->label());
    }
}
