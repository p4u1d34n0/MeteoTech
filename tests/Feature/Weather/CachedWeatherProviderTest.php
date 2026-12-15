<?php

namespace Tests\Feature\Weather;

use App\Weather\CachedWeatherProvider;
use App\Weather\Condition;
use App\Weather\Data\CurrentWeather;
use App\Weather\Data\DailyForecast;
use App\Weather\Data\Forecast;
use App\Weather\Data\HourlyForecast;
use App\Weather\Data\Location;
use App\Weather\PressureTrend;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class CachedWeatherProviderTest extends TestCase
{
    private const int CACHE_SECONDS = 300;

    private MockInterface $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = Mockery::mock(WeatherProvider::class);
    }

    public function test_repeat_forecast_is_served_from_the_cache(): void
    {
        $this->provider->shouldReceive('forecast')->once()->with(51.5, -0.12)->andReturn($this->forecast());

        $first = $this->cached()->forecast(51.5, -0.12);
        $second = $this->cached()->forecast(51.5, -0.12);

        $this->assertEquals($first, $second);
    }

    public function test_search_ignores_case_and_surrounding_spaces(): void
    {
        $this->provider->shouldReceive('search')->once()->andReturn([$this->location()]);

        $this->cached()->search('London');
        $this->cached()->search('  london ');
    }

    public function test_different_coordinates_are_cached_separately(): void
    {
        $this->provider->shouldReceive('forecast')->once()->with(51.5, -0.12)->andReturn($this->forecast());
        $this->provider->shouldReceive('forecast')->once()->with(48.85, 2.35)->andReturn($this->forecast());

        $this->cached()->forecast(51.5, -0.12);
        $this->cached()->forecast(48.85, 2.35);
    }

    public function test_stale_forecast_is_served_while_it_refreshes(): void
    {
        $this->withoutDefer();
        $this->provider->shouldReceive('forecast')->twice()->andReturn($this->forecast(13.6), $this->forecast(9.0));

        $this->cached()->forecast(51.5, -0.12);
        $this->travel(self::CACHE_SECONDS + 1)->seconds();

        $this->assertSame(13.6, $this->cached()->forecast(51.5, -0.12)->current->temperature);
        $this->assertSame(9.0, $this->cached()->forecast(51.5, -0.12)->current->temperature);
    }

    public function test_forecast_is_fetched_again_once_too_stale(): void
    {
        $this->provider->shouldReceive('forecast')->twice()->andReturn($this->forecast(13.6), $this->forecast(9.0));

        $this->cached()->forecast(51.5, -0.12);
        $this->travel(self::CACHE_SECONDS * 2 + 1)->seconds();

        $this->assertSame(9.0, $this->cached()->forecast(51.5, -0.12)->current->temperature);
    }

    public function test_failed_forecasts_are_not_cached(): void
    {
        $this->provider->shouldReceive('forecast')->twice()->andReturnUsing(
            fn () => throw new WeatherUnavailable,
            fn () => $this->forecast(),
        );

        try {
            $this->cached()->forecast(51.5, -0.12);
        } catch (WeatherUnavailable) {
        }

        $this->assertEquals($this->forecast(), $this->cached()->forecast(51.5, -0.12));
    }

    public function test_failed_searches_are_not_cached(): void
    {
        $this->provider->shouldReceive('search')->twice()->andReturnUsing(
            fn () => throw new WeatherUnavailable,
            fn () => [$this->location()],
        );

        try {
            $this->cached()->search('London');
        } catch (WeatherUnavailable) {
        }

        $this->assertEquals([$this->location()], $this->cached()->search('London'));
    }

    public function test_cached_objects_survive_the_file_cache(): void
    {
        $store = Cache::build(['driver' => 'file', 'path' => storage_path('framework/testing/cache')]);
        $store->flush();
        $this->provider->shouldReceive('forecast')->once()->andReturn($this->forecast());
        $this->provider->shouldReceive('search')->once()->andReturn([$this->location()]);

        $cached = new CachedWeatherProvider($this->provider, $store, self::CACHE_SECONDS);
        $cached->forecast(51.5, -0.12);
        $cached->search('London');

        $this->assertEquals($this->forecast(), $cached->forecast(51.5, -0.12));
        $this->assertEquals([$this->location()], $cached->search('London'));
    }

    private function cached(): CachedWeatherProvider
    {
        return new CachedWeatherProvider($this->provider, Cache::store('array'), self::CACHE_SECONDS);
    }

    private function location(): Location
    {
        return new Location('London', 'England', 'United Kingdom', 51.5, -0.12);
    }

    private function forecast(float $temperature = 13.6): Forecast
    {
        $at = fn (string $time) => CarbonImmutable::parse($time, 'Europe/London');

        return new Forecast(
            current: new CurrentWeather(
                observedAt: $at('2026-12-15 13:15'),
                condition: Condition::Cloudy,
                description: 'Overcast',
                isDay: true,
                temperature: $temperature,
                feelsLike: 11.4,
                humidity: 83,
                dewPoint: 10.1,
                pressure: 1004.0,
                pressureTrend: PressureTrend::Falling,
                windSpeed: 17.3,
                windDirection: 220,
                windGusts: 32.0,
            ),
            hours: [
                new HourlyForecast(
                    time: $at('2026-12-15 14:00'),
                    condition: Condition::Rain,
                    isDay: true,
                    temperature: 13.0,
                    chanceOfRain: 60,
                ),
            ],
            days: [
                new DailyForecast(
                    date: $at('2026-12-16'),
                    condition: Condition::Rain,
                    high: 12.5,
                    low: 6.4,
                    chanceOfRain: 82,
                    sunrise: $at('2026-12-16 08:00'),
                    sunset: $at('2026-12-16 15:51'),
                ),
            ],
        );
    }
}
