<?php

namespace App\Livewire\Concerns;

use App\Weather\Data\Forecast;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;

trait WithChosenLocation
{
    #[Url]
    public ?float $lat = null;

    #[Url]
    public ?float $lon = null;

    #[Url]
    public string $place = '';

    #[On('location-changed')]
    public function changeLocation(float $latitude, float $longitude, string $place): void
    {
        $this->lat = $latitude;
        $this->lon = $longitude;
        $this->place = $place;
    }

    protected function placeName(): string
    {
        return $this->hasValidCoordinates() ? $this->place : config('weather.default_location.place');
    }

    protected function forecast(): ?Forecast
    {
        [$latitude, $longitude] = $this->hasValidCoordinates()
            ? [$this->lat, $this->lon]
            : [config('weather.default_location.latitude'), config('weather.default_location.longitude')];

        try {
            return app(WeatherProvider::class)->forecast($latitude, $longitude);
        } catch (WeatherUnavailable $e) {
            report($e);

            return null;
        }
    }

    private function hasValidCoordinates(): bool
    {
        return $this->lat !== null && $this->lon !== null && abs($this->lat) <= 90 && abs($this->lon) <= 180;
    }
}
