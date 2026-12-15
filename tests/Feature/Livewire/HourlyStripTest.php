<?php

namespace Tests\Feature\Livewire;

use App\Livewire\HourlyStrip;
use App\Weather\Condition;
use App\Weather\Data\Forecast;
use App\Weather\Data\HourlyForecast;
use App\Weather\FakeWeatherProvider;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class HourlyStripTest extends TestCase
{
    private MockInterface $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = Mockery::mock(WeatherProvider::class);
        $this->app->instance(WeatherProvider::class, $this->provider);
    }

    public function test_it_shows_the_configured_hours_starting_with_now(): void
    {
        config(['weather.forecast_hours' => 6]);
        $this->provider->shouldReceive('forecast')->andReturn($this->fakeForecast());

        Livewire::test(HourlyStrip::class)
            ->assertSeeInOrder(['Hourly', 'Now'])
            ->assertViewHas('hours', fn (array $hours) => count($hours) === 6);
    }

    public function test_times_are_in_the_places_timezone(): void
    {
        $tokyo = fn (string $time) => CarbonImmutable::parse($time, 'Asia/Tokyo');
        $this->provider->shouldReceive('forecast')->with(35.6895, 139.69171)->andReturn($this->forecastWithHours([
            new HourlyForecast($tokyo('2026-12-16 05:00'), Condition::Clear, false, 4.0, 0),
            new HourlyForecast($tokyo('2026-12-16 06:00'), Condition::Clear, false, 4.0, 0),
        ]));

        Livewire::withQueryParams(['lat' => 35.6895, 'lon' => 139.69171, 'place' => 'Tokyo'])
            ->test(HourlyStrip::class)
            ->assertSee('06:00');
    }

    public function test_each_hour_shows_its_chance_of_rain(): void
    {
        $now = CarbonImmutable::parse('2026-12-15 17:00', 'Europe/London');
        $this->provider->shouldReceive('forecast')->andReturn($this->forecastWithHours([
            new HourlyForecast($now, Condition::Rain, true, 7.0, 80),
            new HourlyForecast($now->addHour(), Condition::Rain, true, 7.0, 60),
            new HourlyForecast($now->addHours(2), Condition::Cloudy, true, 6.0, null),
        ]));

        Livewire::test(HourlyStrip::class)
            ->assertSeeInOrder(['Now', '80%', '18:00', '60%', '19:00'])
            ->assertDontSee('null%');
    }

    public function test_keyboard_users_can_reach_and_scroll_the_strip_and_hear_rain_chances_in_full(): void
    {
        $this->provider->shouldReceive('forecast')->andReturn($this->fakeForecast());

        Livewire::test(HourlyStrip::class)
            ->assertSeeHtml('tabindex="0" aria-label="Hourly forecast, scrolls sideways"')
            ->assertSeeHtml('%<span class="sr-only"> chance of rain</span>');
    }

    public function test_it_switches_when_another_place_is_chosen(): void
    {
        $this->provider->shouldReceive('forecast')->with(51.50853, -0.12574)->once()->andReturn($this->fakeForecast());
        $this->provider->shouldReceive('forecast')->with(40.71427, -74.00597)->once()->andReturn($this->fakeForecast());

        Livewire::test(HourlyStrip::class)
            ->dispatch('location-changed', latitude: 40.71427, longitude: -74.00597, place: 'New York')
            ->assertSet('place', 'New York');
    }

    public function test_it_hides_when_the_forecast_fails(): void
    {
        $this->provider->shouldReceive('forecast')->andThrow(new WeatherUnavailable);

        Livewire::test(HourlyStrip::class)
            ->assertDontSee('Hourly')
            ->assertSeeHtml('hidden');
    }

    public function test_it_refreshes_at_the_configured_interval(): void
    {
        config(['weather.poll_seconds' => 45]);
        $this->provider->shouldReceive('forecast')->andReturn($this->fakeForecast());

        Livewire::test(HourlyStrip::class)->assertSeeHtml('wire:poll.45s');
    }

    private function fakeForecast(): Forecast
    {
        return $this->app->make(FakeWeatherProvider::class)->forecast(51.5, -0.12);
    }

    private function forecastWithHours(array $hours): Forecast
    {
        $fake = $this->fakeForecast();

        return new Forecast($fake->current, $hours, $fake->days);
    }
}
