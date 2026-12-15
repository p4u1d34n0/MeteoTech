<?php

namespace Tests\Feature\Livewire;

use App\Livewire\CurrentConditions;
use App\Livewire\UnitToggle;
use App\Weather\FakeWeatherProvider;
use App\Weather\WeatherProvider;
use Livewire\Livewire;
use Tests\TestCase;

class UnitToggleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(WeatherProvider::class, $this->app->make(FakeWeatherProvider::class));
    }

    public function test_choosing_fahrenheit_saves_it_and_tells_the_page(): void
    {
        Livewire::test(UnitToggle::class)
            ->assertSeeHtml('aria-pressed="true"')
            ->call('choose', 'F')
            ->assertSet('units', 'F')
            ->assertDispatched('units-changed', units: 'F');

        $this->assertSame('F', session('units'));
    }

    public function test_an_unknown_choice_falls_back_to_celsius(): void
    {
        Livewire::test(UnitToggle::class)
            ->call('choose', 'K')
            ->assertSet('units', 'C')
            ->assertDispatched('units-changed', units: 'C');
    }

    public function test_temperatures_switch_to_fahrenheit_when_told(): void
    {
        Livewire::test(CurrentConditions::class)
            ->assertSee('7°')
            ->dispatch('units-changed', units: 'F')
            ->assertSee('45°')
            ->assertSee('Feels like 39°');
    }

    public function test_a_fresh_page_uses_the_units_already_in_the_session(): void
    {
        session(['units' => 'F']);

        Livewire::test(CurrentConditions::class)->assertSee('45°');
    }

    public function test_a_tampered_unit_shows_celsius(): void
    {
        session(['units' => 'K']);

        Livewire::test(CurrentConditions::class)->assertSee('7°');
    }

    public function test_temperatures_just_below_zero_never_show_minus_zero(): void
    {
        $component = Livewire::test(CurrentConditions::class)->instance();

        $this->assertSame('0°', $component->degrees(-0.4));
        $this->assertSame('-1°', $component->degrees(-0.6));
    }
}
