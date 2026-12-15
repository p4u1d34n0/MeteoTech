@use('App\Weather\CompassPoint')

<section wire:poll.{{ $pollSeconds }}s aria-label="Details" @class(['grid grid-cols-2 gap-4 lg:grid-cols-1 lg:auto-rows-fr', 'hidden' => ! $current])>
    @if ($current)
        <x-stat-tile
            label="Wind"
            :value="round($current->windSpeed)"
            unit="km/h"
            :detail="CompassPoint::fromDegrees($current->windDirection)->label().', gusts '.round($current->windGusts)"
        />
        <x-stat-tile label="Humidity" :value="$current->humidity.'%'" :detail="'Dew point '.$this->degrees($current->dewPoint)" />
        @if ($today)
            <x-stat-tile label="Sunset" :value="$today->sunset->format('H:i')" :detail="'Sunrise '.$today->sunrise->format('H:i')" />
        @endif
        <x-stat-tile label="Pressure" :value="round($current->pressure)" :detail="'hPa, '.$current->pressureTrend->value" />
    @endif
</section>
