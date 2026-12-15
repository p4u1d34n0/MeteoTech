<section wire:poll.{{ $pollSeconds }}s aria-labelledby="daily-heading" @class(['rounded-card border border-line bg-surface p-5 shadow-card', 'hidden' => ! $rows])>
    @if ($rows)
        <h2 id="daily-heading" class="mb-2 font-display text-[22px] font-bold">Next {{ count($rows) }} days</h2>
        <ul>
            @foreach ($rows as $row)
                @php($day = $row['day'])
                @php($low = $this->degrees($day->low))
                @php($high = $this->degrees($day->high))
                <li wire:key="day-{{ $day->date->toDateString() }}" @class(['flex h-12 items-center gap-2.5', 'border-b border-line-soft' => ! $loop->last])>
                    <span class="w-11 text-[15px] font-semibold">{{ $loop->first ? 'Today' : $day->date->format('D') }}</span>
                    <x-weather-icon :condition="$day->condition" class="size-6" />
                    <span class="w-[34px] text-xs font-semibold text-brand">
                        @if ($day->chanceOfRain)
                            <span>{{ $day->chanceOfRain }}%<span class="sr-only"> chance of rain</span></span>
                        @endif
                    </span>
                    <span class="w-8 text-right text-[15px] text-muted">{{ $low }}</span>
                    <span class="relative h-2 flex-1 rounded bg-line-soft" role="img" aria-label="Low {{ $low }}, high {{ $high }}">
                        <span class="absolute inset-y-0 rounded bg-brand-mid" style="left:{{ $row['left'] }}%;width:{{ $row['width'] }}%"></span>
                    </span>
                    <span class="w-8 font-display text-base font-bold">{{ $high }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
