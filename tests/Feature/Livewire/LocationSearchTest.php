<?php

namespace Tests\Feature\Livewire;

use App\Livewire\LocationSearch;
use App\Weather\Data\Location;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Illuminate\Support\Facades\Exceptions;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class LocationSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['weather.provider' => 'fake']);
    }

    public function test_short_searches_are_not_sent(): void
    {
        Livewire::test(LocationSearch::class)
            ->set('query', 'Lo')
            ->assertSet('results', [])
            ->assertSet('searched', false)
            ->assertDontSee('No places found');
    }

    public function test_searches_over_100_characters_are_rejected(): void
    {
        Livewire::test(LocationSearch::class)
            ->set('query', str_repeat('a', 101))
            ->assertHasErrors(['query' => 'max'])
            ->assertSee('Searches can be up to 100 characters.');
    }

    public function test_matching_places_are_listed(): void
    {
        Livewire::test(LocationSearch::class)
            ->set('query', 'Lon')
            ->assertCount('results', 1)
            ->assertSee('London, England, United Kingdom')
            ->assertSee('1 place found');
    }

    public function test_the_number_of_places_is_announced(): void
    {
        $this->app->instance(WeatherProvider::class, Mockery::mock(WeatherProvider::class, function ($provider) {
            $provider->shouldReceive('search')->andReturn([
                new Location('Paris', 'Île-de-France', 'France', 48.85341, 2.3488),
                new Location('Paris', 'Texas', 'United States', 33.66094, -95.55551),
            ]);
        }));

        Livewire::test(LocationSearch::class)
            ->set('query', 'Paris')
            ->assertSee('2 places found');
    }

    public function test_choosing_a_place_puts_it_in_the_url_and_tells_the_page(): void
    {
        Livewire::test(LocationSearch::class)
            ->set('query', 'Lon')
            ->call('choose', 0)
            ->assertSet('lat', 51.50853)
            ->assertSet('lon', -0.12574)
            ->assertSet('place', 'London')
            ->assertSet('results', [])
            ->assertDispatched('location-changed', latitude: 51.50853, longitude: -0.12574, place: 'London');
    }

    public function test_over_the_limit_shows_the_wait_and_keeps_the_results(): void
    {
        config(['weather.searches_per_minute' => 1]);

        Livewire::test(LocationSearch::class)
            ->set('query', 'Lon')
            ->set('query', 'Tok')
            ->assertSee('Too many searches. Try again in 60 seconds.')
            ->assertSee('London, England, United Kingdom');
    }

    public function test_a_failing_provider_shows_a_friendly_message(): void
    {
        $this->app->instance(WeatherProvider::class, Mockery::mock(WeatherProvider::class, function ($provider) {
            $provider->shouldReceive('search')->andThrow(new WeatherUnavailable);
        }));

        Livewire::test(LocationSearch::class)
            ->set('query', 'London')
            ->assertSee("Search isn't available right now. Please try again shortly.");
    }

    public function test_a_failing_search_is_logged_but_hitting_the_limit_is_not(): void
    {
        Exceptions::fake();
        config(['weather.searches_per_minute' => 1]);

        Livewire::test(LocationSearch::class)
            ->set('query', 'Lon')
            ->set('query', 'Tok');

        Exceptions::assertNothingReported();

        $this->app->instance(WeatherProvider::class, Mockery::mock(WeatherProvider::class, function ($provider) {
            $provider->shouldReceive('search')->andThrow(new WeatherUnavailable('Open-Meteo request failed.'));
        }));

        Livewire::test(LocationSearch::class)->set('query', 'London');

        Exceptions::assertReported(WeatherUnavailable::class);
    }

    public function test_no_matches_says_so(): void
    {
        Livewire::test(LocationSearch::class)
            ->set('query', 'Atlantis')
            ->assertSet('searched', true)
            ->assertSee('No places found.');
    }
}
