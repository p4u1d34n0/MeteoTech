<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithChosenLocation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CurrentConditions extends Component
{
    use WithChosenLocation;

    public function render(): View
    {
        return view('livewire.current-conditions', [
            'placeName' => $this->placeName(),
            'forecast' => $this->forecast(),
            'pollSeconds' => config('weather.poll_seconds'),
        ]);
    }
}
