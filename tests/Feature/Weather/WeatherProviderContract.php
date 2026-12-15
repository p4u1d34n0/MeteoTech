<?php

namespace Tests\Feature\Weather;

use App\Weather\Data\DailyForecast;
use App\Weather\Data\HourlyForecast;
use App\Weather\Data\Location;
use App\Weather\WeatherProvider;
use Tests\TestCase;

abstract class WeatherProviderContract extends TestCase
{
    abstract protected function provider(): WeatherProvider;

    public function test_search_finds_a_known_place(): void
    {
        $locations = $this->provider()->search('London');

        $this->assertNotEmpty($locations);
        $this->assertLessThanOrEqual(config('weather.search_results'), count($locations));
        $this->assertContainsOnlyInstancesOf(Location::class, $locations);
        $this->assertSame('London', $locations[0]->name);
    }

    public function test_search_returns_an_empty_list_for_an_unknown_place(): void
    {
        $this->assertSame([], $this->provider()->search('Xyzzyqwv'));
    }

    public function test_forecast_has_the_configured_hours_in_order(): void
    {
        $hours = $this->provider()->forecast(51.50853, -0.12574)->hours;

        $this->assertCount(config('weather.forecast_hours'), $hours);
        $this->assertContainsOnlyInstancesOf(HourlyForecast::class, $hours);

        foreach ($hours as $index => $hour) {
            $this->assertTrue($index === 0 || $hour->time->greaterThan($hours[$index - 1]->time));
            $this->assertTrue($hour->chanceOfRain === null || ($hour->chanceOfRain >= 0 && $hour->chanceOfRain <= 100));
        }
    }

    public function test_forecast_has_the_configured_days_in_order(): void
    {
        $days = $this->provider()->forecast(51.50853, -0.12574)->days;

        $this->assertCount(config('weather.forecast_days'), $days);
        $this->assertContainsOnlyInstancesOf(DailyForecast::class, $days);

        foreach ($days as $index => $day) {
            $this->assertTrue($index === 0 || $day->date->greaterThan($days[$index - 1]->date));
            $this->assertLessThanOrEqual($day->high, $day->low);
            $this->assertTrue($day->sunrise->lessThan($day->sunset));
        }
    }

    public function test_current_conditions_are_within_physical_ranges(): void
    {
        $current = $this->provider()->forecast(51.50853, -0.12574)->current;

        $this->assertNotEmpty($current->description);
        $this->assertGreaterThanOrEqual(0, $current->humidity);
        $this->assertLessThanOrEqual(100, $current->humidity);
        $this->assertGreaterThanOrEqual(0, $current->windDirection);
        $this->assertLessThanOrEqual(360, $current->windDirection);
        $this->assertGreaterThanOrEqual($current->windSpeed, $current->windGusts);
    }
}
