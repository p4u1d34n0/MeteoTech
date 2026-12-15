<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithChosenLocation;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class HourlyStrip extends Component
{
    use WithChosenLocation;

    public function render(): View
    {
        return view('livewire.hourly-strip', [
            'hours' => $this->forecast()?->hours ?? [],
            'pollSeconds' => config('weather.poll_seconds'),
        ]);
    }
}
