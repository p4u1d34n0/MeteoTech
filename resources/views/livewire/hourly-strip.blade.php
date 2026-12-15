<section wire:poll.{{ $pollSeconds }}s aria-labelledby="hourly-heading" @class(['flex flex-col gap-3', 'hidden' => ! $hours])>
    @if ($hours)
        <h2 id="hourly-heading" class="font-display text-[22px] font-bold">Hourly</h2>
        <ul tabindex="0" aria-label="Hourly forecast, scrolls sideways" class="flex gap-2.5 overflow-x-auto rounded-chip pb-1.5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand">
            @foreach ($hours as $hour)
                @php($now = $loop->first)
                <li wire:key="hour-{{ $hour->time->timestamp }}" @class([
                    'flex min-w-[76px] shrink-0 flex-col items-center gap-2 rounded-chip px-2.5 py-3.5',
                    'bg-brand text-white' => $now,
                    'border border-line bg-surface' => ! $now,
                ])>
                    <span class="text-[13px] font-medium">{{ $now ? 'Now' : $hour->time->format('H:i') }}</span>
                    <x-weather-icon :condition="$hour->condition" :is-day="$hour->isDay" :tinted="! $now" @class(['size-[26px]', 'text-white' => $now]) />
                    <span class="font-display text-xl font-bold">{{ $this->degrees($hour->temperature) }}</span>
                    @if ($hour->chanceOfRain !== null)
                        <span @class(['text-xs font-semibold', 'text-indigo-100' => $now, 'text-brand' => ! $now])>{{ $hour->chanceOfRain }}%<span class="sr-only"> chance of rain</span></span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
