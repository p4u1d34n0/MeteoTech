<?php

namespace Tests\Feature\Weather;

use App\Weather\CachedWeatherProvider;
use App\Weather\Data\Forecast;
use App\Weather\Data\Location;
use App\Weather\FakeWeatherProvider;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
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

    public function test_places_within_about_a_kilometre_share_one_forecast(): void
    {
        $this->provider->shouldReceive('forecast')->once()->with(51.51, -0.13)->andReturn($this->forecast());

        $this->cached()->forecast(51.50853, -0.12574);
        $this->cached()->forecast(51.5096, -0.1311);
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
        [$original, $refreshed] = [$this->forecast(), $this->forecast()];
        $this->provider->shouldReceive('forecast')->twice()->andReturn($original, $refreshed);

        $this->cached()->forecast(51.5, -0.12);
        $this->travel(self::CACHE_SECONDS + 1)->seconds();

        $this->assertSame($original, $this->cached()->forecast(51.5, -0.12));
        $this->assertSame($refreshed, $this->cached()->forecast(51.5, -0.12));
    }

    public function test_forecast_is_fetched_again_once_too_stale(): void
    {
        [$original, $refreshed] = [$this->forecast(), $this->forecast()];
        $this->provider->shouldReceive('forecast')->twice()->andReturn($original, $refreshed);

        $this->cached()->forecast(51.5, -0.12);
        $this->travel(self::CACHE_SECONDS * 2 + 1)->seconds();

        $this->assertSame($refreshed, $this->cached()->forecast(51.5, -0.12));
    }

    public function test_failed_forecasts_are_not_cached(): void
    {
        $forecast = $this->forecast();
        $this->provider->shouldReceive('forecast')->twice()->andReturnUsing(
            fn () => throw new WeatherUnavailable,
            fn () => $forecast,
        );

        try {
            $this->cached()->forecast(51.5, -0.12);
        } catch (WeatherUnavailable) {
        }

        $this->assertSame($forecast, $this->cached()->forecast(51.5, -0.12));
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
        $forecast = $this->forecast();
        $this->provider->shouldReceive('forecast')->once()->andReturn($forecast);
        $this->provider->shouldReceive('search')->once()->andReturn([$this->location()]);

        $cached = new CachedWeatherProvider($this->provider, $store, self::CACHE_SECONDS);
        $cached->forecast(51.5, -0.12);
        $cached->search('London');

        $this->assertEquals($forecast, $cached->forecast(51.5, -0.12));
        $this->assertEquals([$this->location()], $cached->search('London'));
    }

    private function cached(): CachedWeatherProvider
    {
        return new CachedWeatherProvider($this->provider, Cache::store('array'), self::CACHE_SECONDS);
    }

    private function location(): Location
    {
        return $this->fake()->search('London')[0];
    }

    private function forecast(): Forecast
    {
        return $this->fake()->forecast(51.5, -0.12);
    }

    private function fake(): FakeWeatherProvider
    {
        return $this->app->make(FakeWeatherProvider::class);
    }
}
