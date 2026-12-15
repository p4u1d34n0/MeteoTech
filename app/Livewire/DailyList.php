<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithChosenLocation;
use App\Livewire\Concerns\WithTemperatureUnit;
use App\Weather\Data\DailyForecast;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class DailyList extends Component
{
    use WithChosenLocation;
    use WithTemperatureUnit;

    private const float RANGE_PADDING = 1.0;

    public function render(): View
    {
        return view('livewire.daily-list', [
            'rows' => $this->rows($this->forecast()?->days ?? []),
            'pollSeconds' => config('weather.poll_seconds'),
        ]);
    }

    private function rows(array $days): array
    {
        if (! $days) {
            return [];
        }

        $coldest = min(array_map(fn (DailyForecast $day) => $day->low, $days)) - self::RANGE_PADDING;
        $warmest = max(array_map(fn (DailyForecast $day) => $day->high, $days)) + self::RANGE_PADDING;
        $span = $warmest - $coldest;

        return array_map(fn (DailyForecast $day) => [
            'day' => $day,
            'left' => round(($day->low - $coldest) / $span * 100, 1),
            'width' => round(($day->high - $day->low) / $span * 100, 1),
        ], $days);
    }
}
