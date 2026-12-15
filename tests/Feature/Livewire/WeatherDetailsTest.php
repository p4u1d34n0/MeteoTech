<?php

namespace Tests\Feature\Livewire;

use App\Livewire\WeatherDetails;
use App\Weather\Data\Forecast;
use App\Weather\FakeWeatherProvider;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Livewire\Livewire;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class WeatherDetailsTest extends TestCase
{
    private MockInterface $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = Mockery::mock(WeatherProvider::class);
        $this->app->instance(WeatherProvider::class, $this->provider);
    }

    public function test_the_four_tiles_show_the_forecast(): void
    {
        $this->provider->shouldReceive('forecast')->andReturn($this->fakeForecast());

        Livewire::test(WeatherDetails::class)
            ->assertSeeInOrder(['Wind', '18', 'km/h', 'South-west, gusts 32'])
            ->assertSeeInOrder(['Humidity', '86%', 'Dew point 5°'])
            ->assertSeeInOrder(['Sunset', '15:51', 'Sunrise 08:01'])
            ->assertSeeInOrder(['Pressure', '1004', 'hPa, falling']);
    }

    public function test_it_switches_when_another_place_is_chosen(): void
    {
        $this->provider->shouldReceive('forecast')->with(51.50853, -0.12574)->once()->andReturn($this->fakeForecast());
        $this->provider->shouldReceive('forecast')->with(40.71427, -74.00597)->once()->andReturn($this->fakeForecast());

        Livewire::test(WeatherDetails::class)
            ->dispatch('location-changed', latitude: 40.71427, longitude: -74.00597, place: 'New York')
            ->assertSet('place', 'New York');
    }

    public function test_it_hides_when_the_forecast_fails(): void
    {
        $this->provider->shouldReceive('forecast')->andThrow(new WeatherUnavailable);

        Livewire::test(WeatherDetails::class)
            ->assertDontSee('Wind')
            ->assertSeeHtml('hidden');
    }

    public function test_it_refreshes_at_the_configured_interval(): void
    {
        config(['weather.poll_seconds' => 45]);
        $this->provider->shouldReceive('forecast')->andReturn($this->fakeForecast());

        Livewire::test(WeatherDetails::class)->assertSeeHtml('wire:poll.45s');
    }

    private function fakeForecast(): Forecast
    {
        return $this->app->make(FakeWeatherProvider::class)->forecast(51.5, -0.12);
    }
}
