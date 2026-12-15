<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithTemperatureUnit;
use App\Weather\TemperatureUnit;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class UnitToggle extends Component
{
    use WithTemperatureUnit;

    public function choose(string $units): void
    {
        $this->units = (TemperatureUnit::tryFrom($units) ?? TemperatureUnit::Celsius)->value;

        $this->dispatch('units-changed', units: $this->units);
    }

    public function render(): View
    {
        return view('livewire.unit-toggle', [
            'selected' => $this->temperatureUnit(),
            'options' => TemperatureUnit::cases(),
        ]);
    }
}
