<?php

namespace Tests\Feature\Livewire;

use App\Livewire\CurrentConditions;
use App\Weather\Condition;
use App\Weather\FakeWeatherProvider;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Exceptions;
use Livewire\Livewire;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CurrentConditionsTest extends TestCase
{
    private MockInterface $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = Mockery::mock(WeatherProvider::class);
        $this->app->instance(WeatherProvider::class, $this->provider);
    }

    public function test_with_nothing_in_the_url_it_shows_london(): void
    {
        $this->expectForecastFor(51.50853, -0.12574);

        Livewire::test(CurrentConditions::class)
            ->assertSee('London')
            ->assertSee('7°')
            ->assertSee('Light rain')
            ->assertSee('Feels like 4°')
            ->assertSee('High 8° · Low 3°');
    }

    public function test_the_time_shown_is_when_the_reading_was_updated(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-15 20:45'));
        $this->expectForecastFor(51.50853, -0.12574);

        Livewire::test(CurrentConditions::class)->assertSee('Tue 15 Dec · Updated 20:45');
    }

    public function test_a_place_in_the_url_is_shown(): void
    {
        $this->expectForecastFor(35.6895, 139.69171);

        Livewire::withQueryParams(['lat' => 35.6895, 'lon' => 139.69171, 'place' => 'Tokyo'])
            ->test(CurrentConditions::class)
            ->assertSee('Tokyo');
    }

    public function test_a_chosen_place_replaces_the_current_one(): void
    {
        $this->expectForecastFor(51.50853, -0.12574);
        $this->expectForecastFor(40.71427, -74.00597);

        Livewire::test(CurrentConditions::class)
            ->dispatch('location-changed', latitude: 40.71427, longitude: -74.00597, place: 'New York')
            ->assertSet('place', 'New York')
            ->assertSee('New York');
    }

    #[DataProvider('outOfRangeCoordinates')]
    public function test_out_of_range_coordinates_fall_back_to_london(float $latitude, float $longitude): void
    {
        $this->expectForecastFor(51.50853, -0.12574);

        Livewire::withQueryParams(['lat' => $latitude, 'lon' => $longitude, 'place' => 'Nowhere'])
            ->test(CurrentConditions::class)
            ->assertSee('London')
            ->assertDontSee('Nowhere');
    }

    public static function outOfRangeCoordinates(): array
    {
        return [
            'latitude above 90' => [91.0, 0.0],
            'latitude below -90' => [-91.0, 0.0],
            'longitude above 180' => [0.0, 181.0],
            'longitude below -180' => [0.0, -181.0],
        ];
    }

    public function test_a_failing_provider_shows_a_friendly_card(): void
    {
        $this->provider->shouldReceive('forecast')->andThrow(new WeatherUnavailable);

        Livewire::test(CurrentConditions::class)
            ->assertSee('London')
            ->assertSee("The weather isn't available right now.", escape: false);
    }

    public function test_a_failing_forecast_is_logged(): void
    {
        Exceptions::fake();
        $this->provider->shouldReceive('forecast')->andThrow(new WeatherUnavailable('Open-Meteo request failed.'));

        Livewire::test(CurrentConditions::class);

        Exceptions::assertReported(fn (WeatherUnavailable $e) => $e->getMessage() === 'Open-Meteo request failed.');
    }

    public function test_the_icon_follows_the_condition_and_shows_a_moon_at_night(): void
    {
        $this->blade('<x-weather-icon :condition="$condition" :is-day="true" />', ['condition' => Condition::Clear])
            ->assertSee('data-icon="sun"', escape: false);
        $this->blade('<x-weather-icon :condition="$condition" :is-day="false" />', ['condition' => Condition::Clear])
            ->assertSee('data-icon="moon"', escape: false);
        $this->blade('<x-weather-icon :condition="$condition" />', ['condition' => Condition::Drizzle])
            ->assertSee('data-icon="rain"', escape: false);
        $this->blade('<x-weather-icon :condition="$condition" />', ['condition' => Condition::Fog])
            ->assertSee('data-icon="cloud"', escape: false);
        $this->blade('<x-weather-icon :condition="$condition" />', ['condition' => Condition::Unknown])
            ->assertDontSee('<svg', escape: false);
    }

    public function test_icons_carry_their_condition_for_screen_readers_and_as_a_tooltip(): void
    {
        $this->blade('<x-weather-icon :condition="$condition" />', ['condition' => Condition::Rain])
            ->assertSee('role="img"', escape: false)
            ->assertSee('aria-label="Rain"', escape: false)
            ->assertSee('<title>Rain</title>', escape: false);
        $this->blade('<x-weather-icon :condition="$condition" />', ['condition' => Condition::Unknown])
            ->assertSee('<span class="sr-only">Unknown conditions</span>', escape: false);
    }

    public function test_the_background_icon_is_decorative(): void
    {
        $this->expectForecastFor(51.50853, -0.12574);

        Livewire::test(CurrentConditions::class)
            ->assertSeeHtml('aria-hidden="true"')
            ->assertDontSeeHtml('<title>');
    }

    public function test_it_refreshes_at_the_configured_interval(): void
    {
        config(['weather.poll_seconds' => 45]);
        $this->expectForecastFor(51.50853, -0.12574);

        Livewire::test(CurrentConditions::class)->assertSeeHtml('wire:poll.45s');
    }

    private function expectForecastFor(float $latitude, float $longitude): void
    {
        $forecast = $this->app->make(FakeWeatherProvider::class)->forecast($latitude, $longitude);

        $this->provider->shouldReceive('forecast')->with($latitude, $longitude)->andReturn($forecast);
    }
}
