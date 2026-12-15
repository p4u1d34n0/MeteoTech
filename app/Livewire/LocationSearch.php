<?php

namespace App\Livewire;

use App\Weather\Data\Location;
use App\Weather\TooManySearches;
use App\Weather\WeatherProvider;
use App\Weather\WeatherUnavailable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class LocationSearch extends Component
{
    private const int MIN_LENGTH = 3;

    private const int MAX_LENGTH = 100;

    public string $query = '';

    #[Url]
    public ?float $lat = null;

    #[Url]
    public ?float $lon = null;

    #[Url]
    public string $place = '';

    #[Locked]
    public array $results = [];

    #[Locked]
    public bool $searched = false;

    #[Locked]
    public ?string $notice = null;

    private WeatherProvider $weather;

    public function boot(WeatherProvider $weather): void
    {
        $this->weather = $weather;
    }

    public function updatedQuery(): void
    {
        $this->notice = null;
        $this->validate(['query' => 'max:'.self::MAX_LENGTH]);

        $query = trim($this->query);

        if (mb_strlen($query) < self::MIN_LENGTH) {
            $this->results = [];
            $this->searched = false;

            return;
        }

        try {
            $this->results = array_map(fn (Location $location) => [
                'name' => $location->name,
                'label' => $location->label(),
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
            ], $this->weather->search($query));
            $this->searched = true;
        } catch (TooManySearches $refused) {
            $this->notice = "Too many searches. Try again in {$refused->retryAfterSeconds} seconds.";
        } catch (WeatherUnavailable $e) {
            report($e);
            $this->notice = "Search isn't available right now. Please try again shortly.";
        }
    }

    public function choose(int $index): void
    {
        $choice = $this->results[$index] ?? null;

        if ($choice === null) {
            return;
        }

        $this->lat = $choice['latitude'];
        $this->lon = $choice['longitude'];
        $this->place = $choice['name'];
        $this->reset('query', 'results', 'searched', 'notice');

        $this->dispatch('location-changed', latitude: $this->lat, longitude: $this->lon, place: $this->place);
    }

    public function render(): View
    {
        return view('livewire.location-search', ['maxLength' => self::MAX_LENGTH]);
    }
}
