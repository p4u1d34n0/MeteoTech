<?php

namespace Tests\Feature\Weather;

use App\Weather\FakeWeatherProvider;
use App\Weather\RateLimitedWeatherProvider;
use App\Weather\TooManySearches;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Illuminate\Cache\RateLimiter;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class RateLimitedWeatherProviderTest extends TestCase
{
    private const int SEARCHES_PER_MINUTE = 10;

    private const int FORECASTS_PER_MINUTE = 5;

    private MockInterface $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = Mockery::mock(WeatherProvider::class);
    }

    public function test_the_search_after_the_limit_is_refused_with_the_seconds_left(): void
    {
        $this->provider->shouldReceive('search')->times(self::SEARCHES_PER_MINUTE)->andReturn([]);
        $this->searchUpToTheLimit('203.0.113.1');

        try {
            $this->limited('203.0.113.1')->search('London');
            $this->fail('The search after the limit was not refused.');
        } catch (TooManySearches $refused) {
            $this->assertSame(60, $refused->retryAfterSeconds);
            $this->assertSame('Too many searches. Try again in 60 seconds.', $refused->getMessage());
        }
    }

    public function test_searches_that_find_nothing_still_count(): void
    {
        $this->provider->shouldReceive('search')->andReturn([]);
        $this->searchUpToTheLimit('203.0.113.1');

        $this->expectException(TooManySearches::class);

        $this->limited('203.0.113.1')->search('Nowhere');
    }

    public function test_each_visitor_has_their_own_limit(): void
    {
        $this->provider->shouldReceive('search')->times(self::SEARCHES_PER_MINUTE + 1)->andReturn([]);
        $this->searchUpToTheLimit('203.0.113.1');

        $this->assertSame([], $this->limited('203.0.113.2')->search('London'));
    }

    public function test_searches_and_forecasts_have_separate_limits(): void
    {
        $forecast = $this->app->make(FakeWeatherProvider::class)->forecast(51.5, -0.12);
        $this->provider->shouldReceive('search')->andReturn([]);
        $this->provider->shouldReceive('forecast')->andReturn($forecast);
        $this->searchUpToTheLimit('203.0.113.1');

        $this->assertSame($forecast, $this->limited('203.0.113.1')->forecast(51.5, -0.12));
    }

    public function test_the_forecast_after_the_limit_is_refused_with_the_seconds_left(): void
    {
        $forecast = $this->app->make(FakeWeatherProvider::class)->forecast(51.5, -0.12);
        $this->provider->shouldReceive('forecast')->times(self::FORECASTS_PER_MINUTE)->andReturn($forecast);

        foreach (range(1, self::FORECASTS_PER_MINUTE) as $place) {
            $this->limited('203.0.113.1')->forecast($place, 0.0);
        }

        $this->expectException(WeatherUnavailable::class);
        $this->expectExceptionMessage('Too many forecast requests. Try again in 60 seconds.');

        $this->limited('203.0.113.1')->forecast(50.0, 0.0);
    }

    public function test_the_limit_resets_after_a_minute(): void
    {
        $this->provider->shouldReceive('search')->andReturn([]);
        $this->searchUpToTheLimit('203.0.113.1');

        $this->travel(61)->seconds();

        $this->assertSame([], $this->limited('203.0.113.1')->search('London'));
    }

    private function searchUpToTheLimit(string $visitor): void
    {
        foreach (range(1, self::SEARCHES_PER_MINUTE) as $search) {
            $this->limited($visitor)->search("Place {$search}");
        }
    }

    private function limited(string $visitor): RateLimitedWeatherProvider
    {
        return new RateLimitedWeatherProvider(
            provider: $this->provider,
            limiter: $this->app->make(RateLimiter::class),
            visitor: $visitor,
            searchesPerMinute: self::SEARCHES_PER_MINUTE,
            forecastsPerMinute: self::FORECASTS_PER_MINUTE,
        );
    }
}
