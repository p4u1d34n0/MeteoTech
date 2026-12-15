<?php

namespace Tests\Feature\Weather;

use App\Weather\WeatherProvider;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class WeatherProviderBindingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['api.open-meteo.com/*' => Http::response($this->fixture('open-meteo/forecast-london'))]);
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

    public function test_fake_provider_can_be_chosen_and_makes_no_http_calls(): void
    {
        config(['weather.provider' => 'fake']);

        $forecast = $this->app->make(WeatherProvider::class)->forecast(51.5, -0.12);

        $this->assertSame('Light rain', $forecast->current->description);
        Http::assertNothingSent();
    }

    public function test_unknown_provider_gives_a_clear_error(): void
    {
        config(['weather.provider' => 'openmeteo']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown weather provider [openmeteo].');

        $this->app->make(WeatherProvider::class);
    }
}
