<?php

namespace App\Livewire\Concerns;

use App\Weather\TemperatureUnit;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;

trait WithTemperatureUnit
{
    #[Session(key: 'units')]
    public string $units = 'C';

    #[On('units-changed')]
    public function changeUnits(string $units): void
    {
        $this->units = $units;
    }

    public function degrees(float $celsius): string
    {
        return (int) round($this->temperatureUnit()->fromCelsius($celsius)).'°';
    }

    protected function temperatureUnit(): TemperatureUnit
    {
        return TemperatureUnit::tryFrom($this->units) ?? TemperatureUnit::Celsius;
    }
}
