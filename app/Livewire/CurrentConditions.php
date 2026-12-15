<?php

namespace App\Livewire;

use App\Weather\Data\Forecast;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class CurrentConditions extends Component
{
    #[Url]
    public ?float $lat = null;

    #[Url]
    public ?float $lon = null;

    #[Url]
    public string $place = '';

    private WeatherProvider $weather;

    public function boot(WeatherProvider $weather): void
    {
        $this->weather = $weather;
    }

    #[On('location-changed')]
    public function changeLocation(float $latitude, float $longitude, string $place): void
    {
        $this->lat = $latitude;
        $this->lon = $longitude;
        $this->place = $place;
    }

    public function render(): View
    {
        [$latitude, $longitude, $placeName] = $this->location();

        return view('livewire.current-conditions', [
            'placeName' => $placeName,
            'forecast' => $this->forecast($latitude, $longitude),
            'pollSeconds' => config('weather.poll_seconds'),
        ]);
    }

    private function location(): array
    {
        if ($this->lat !== null && $this->lon !== null && abs($this->lat) <= 90 && abs($this->lon) <= 180) {
            return [$this->lat, $this->lon, $this->place];
        }

        $default = config('weather.default_location');

        return [$default['latitude'], $default['longitude'], $default['place']];
    }

    private function forecast(float $latitude, float $longitude): ?Forecast
    {
        try {
            return $this->weather->forecast($latitude, $longitude);
        } catch (WeatherUnavailable) {
            return null;
        }
    }
}
