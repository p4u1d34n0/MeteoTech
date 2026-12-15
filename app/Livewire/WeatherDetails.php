<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithChosenLocation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class WeatherDetails extends Component
{
    use WithChosenLocation;

    public function render(): View
    {
        $forecast = $this->forecast();

        return view('livewire.weather-details', [
            'current' => $forecast?->current,
            'today' => $forecast?->days[0] ?? null,
            'pollSeconds' => config('weather.poll_seconds'),
        ]);
    }
}
