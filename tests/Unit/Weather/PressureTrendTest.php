<?php

namespace Tests\Unit\Weather;

use App\Weather\PressureTrend;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PressureTrendTest extends TestCase
{
    #[DataProvider('changes')]
    public function test_trend_follows_a_one_hpa_threshold(float $now, float $later, PressureTrend $expected): void
    {
        $this->assertSame($expected, PressureTrend::between($now, $later));
    }

    public static function changes(): array
    {
        return [
            'up 1 hPa' => [1000.0, 1001.0, PressureTrend::Rising],
            'up 0.9 hPa' => [1000.0, 1000.9, PressureTrend::Steady],
            'no change' => [1000.0, 1000.0, PressureTrend::Steady],
            'down 0.9 hPa' => [1000.0, 999.1, PressureTrend::Steady],
            'down 1 hPa' => [1000.0, 999.0, PressureTrend::Falling],
        ];
    }
}
