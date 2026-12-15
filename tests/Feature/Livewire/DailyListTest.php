<?php

namespace Tests\Feature\Livewire;

use App\Livewire\DailyList;
use App\Weather\Condition;
use App\Weather\Data\DailyForecast;
use App\Weather\Data\Forecast;
use App\Weather\FakeWeatherProvider;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class DailyListTest extends TestCase
{
    private MockInterface $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = Mockery::mock(WeatherProvider::class);
        $this->app->instance(WeatherProvider::class, $this->provider);
    }

    public function test_it_shows_the_configured_number_of_days(): void
    {
        config(['weather.forecast_days' => 7]);
        $this->provider->shouldReceive('forecast')->andReturn($this->fakeForecast());

        Livewire::test(DailyList::class)
            ->assertSee('Next 7 days')
            ->assertSee('Today')
            ->assertViewHas('rows', fn (array $rows) => count($rows) === 7);
    }

    public function test_a_zero_chance_of_rain_is_left_blank(): void
    {
        $this->provider->shouldReceive('forecast')->andReturn($this->forecastWithDays([
            $this->day(0, low: 3, high: 8, chanceOfRain: 0),
            $this->day(1, low: 3, high: 8, chanceOfRain: 45),
        ]));

        Livewire::test(DailyList::class)
            ->assertSeeHtml('>45%<span class="sr-only"> chance of rain</span>')
            ->assertDontSeeHtml('>0%<span');
    }

    public function test_range_bars_are_scaled_across_all_days_with_padding(): void
    {
        $this->provider->shouldReceive('forecast')->andReturn($this->forecastWithDays([
            $this->day(0, low: 0, high: 10),
            $this->day(1, low: 5, high: 20),
        ]));

        Livewire::test(DailyList::class)
            ->assertSeeHtml('left:4.5%;width:45.5%')
            ->assertSeeHtml('left:27.3%;width:68.2%');
    }

    public function test_each_bar_is_labelled_for_screen_readers(): void
    {
        $this->provider->shouldReceive('forecast')->andReturn($this->forecastWithDays([
            $this->day(0, low: 2.6, high: 8.4),
        ]));

        Livewire::test(DailyList::class)->assertSeeHtml('aria-label="Low 3°, high 8°"');
    }

    public function test_it_switches_when_another_place_is_chosen(): void
    {
        $this->provider->shouldReceive('forecast')->with(51.50853, -0.12574)->once()->andReturn($this->fakeForecast());
        $this->provider->shouldReceive('forecast')->with(40.71427, -74.00597)->once()->andReturn($this->fakeForecast());

        Livewire::test(DailyList::class)
            ->dispatch('location-changed', latitude: 40.71427, longitude: -74.00597, place: 'New York')
            ->assertSet('place', 'New York');
    }

    public function test_it_hides_when_the_forecast_fails(): void
    {
        $this->provider->shouldReceive('forecast')->andThrow(new WeatherUnavailable);

        Livewire::test(DailyList::class)
            ->assertDontSee('Next')
            ->assertSeeHtml('hidden');
    }

    private function day(int $offset, float $low, float $high, ?int $chanceOfRain = 10): DailyForecast
    {
        $date = CarbonImmutable::parse('2026-12-15', 'Europe/London')->addDays($offset);

        return new DailyForecast($date, Condition::Cloudy, $high, $low, $chanceOfRain, $date->setTime(8, 1), $date->setTime(15, 51));
    }

    private function fakeForecast(): Forecast
    {
        return $this->app->make(FakeWeatherProvider::class)->forecast(51.5, -0.12);
    }

    private function forecastWithDays(array $days): Forecast
    {
        $fake = $this->fakeForecast();

        return new Forecast($fake->current, $fake->hours, $days);
    }
}
