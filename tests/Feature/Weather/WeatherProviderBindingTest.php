<?php

namespace Tests\Feature\Weather;

use App\Weather\TooManySearches;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WeatherProviderBindingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/forecast-london')),
            'geocoding-api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/search-london')),
        ]);
    }

    public function test_app_uses_cached_open_meteo_by_default(): void
    {
        $weather = $this->app->make(WeatherProvider::class);

        $weather->forecast(51.5, -0.12);
        $weather->forecast(51.5, -0.12);

        Http::assertSentCount(1);
    }

    public function test_cache_time_comes_from_config(): void
    {
        config(['weather.cache_seconds' => 60]);
        $weather = $this->app->make(WeatherProvider::class);

        $weather->forecast(51.5, -0.12);
        $this->travel(121)->seconds();
        $weather->forecast(51.5, -0.12);

        Http::assertSentCount(2);
    }

    public function test_repeated_searches_answered_by_the_cache_are_never_limited(): void
    {
        $weather = $this->app->make(WeatherProvider::class);

        foreach (range(1, 11) as $search) {
            $weather->search('London');
        }

        Http::assertSentCount(1);
    }

    public function test_searches_that_reach_open_meteo_are_limited_per_minute(): void
    {
        config(['weather.searches_per_minute' => 10]);
        $weather = $this->app->make(WeatherProvider::class);

        foreach (range(1, 10) as $search) {
            $weather->search("London {$search}");
        }

        $this->expectException(TooManySearches::class);

        $weather->search('London 11');
    }

    public function test_looping_over_places_is_limited_but_revisiting_one_is_not(): void
    {
        config(['weather.forecasts_per_minute' => 3]);
        $weather = $this->app->make(WeatherProvider::class);

        foreach (range(1, 10) as $visit) {
            $weather->forecast(51.5, -0.12);
        }
        $weather->forecast(48.85, 2.35);
        $weather->forecast(40.71, -74.01);

        $this->expectException(WeatherUnavailable::class);

        $weather->forecast(35.69, 139.69);
    }

    public function test_fake_provider_can_be_chosen_and_makes_no_http_calls(): void
    {
        config(['weather.provider' => 'fake']);

        $forecast = $this->app->make(WeatherProvider::class)->forecast(51.5, -0.12);

        $this->assertSame('Light rain', $forecast->current->description);
        Http::assertNothingSent();
    }

    #[DataProvider('positiveSettings')]
    public function test_settings_below_one_give_a_clear_error(string $key, string $variable): void
    {
        config([$key => 0]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("{$variable} must be at least 1.");

        $this->app->make(WeatherProvider::class);
    }

    public static function positiveSettings(): array
    {
        return [
            ['weather.search_results', 'WEATHER_SEARCH_RESULTS'],
            ['weather.forecast_days', 'WEATHER_FORECAST_DAYS'],
            ['weather.forecast_hours', 'WEATHER_FORECAST_HOURS'],
            ['weather.searches_per_minute', 'WEATHER_SEARCHES_PER_MINUTE'],
            ['weather.forecasts_per_minute', 'WEATHER_FORECASTS_PER_MINUTE'],
        ];
    }

    public function test_unknown_provider_gives_a_clear_error(): void
    {
        config(['weather.provider' => 'openmeteo']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown weather provider [openmeteo].');

        $this->app->make(WeatherProvider::class);
    }
}
