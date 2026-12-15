<section wire:poll.{{ $pollSeconds }}s aria-label="Current conditions" class="relative flex flex-col gap-7 overflow-hidden rounded-hero border border-line bg-surface p-8 shadow-card">
    @if ($forecast)
        @php($current = $forecast->current)
        @php($today = $forecast->days[0] ?? null)

        <x-weather-icon :condition="$current->condition" :is-day="$current->isDay" :tinted="false" decorative class="pointer-events-none absolute -top-16 -right-12 size-[400px] text-ink opacity-[0.06] [stroke-width:0.9]" />

        <div class="relative flex flex-1 flex-col gap-2.5">
            <p class="flex flex-wrap items-baseline gap-2.5">
                <span class="text-[15px] font-semibold">{{ $placeName }}</span>
                <span class="text-sm text-muted">{{ $current->observedAt->format('D j M') }} · Updated {{ $current->observedAt->format('H:i') }}</span>
            </p>
            <p class="mt-3 font-display text-[112px] leading-[0.9] font-light tracking-[-5px] sm:text-[144px] sm:tracking-[-7px]">{{ $this->degrees($current->temperature) }}</p>
            <p class="font-display text-[26px] font-medium tracking-tight">{{ $current->description }}</p>
            <p class="text-[15px] text-muted">
                Feels like {{ $this->degrees($current->feelsLike) }}
                @if ($today)
                    · High {{ $this->degrees($today->high) }} · Low {{ $this->degrees($today->low) }}
                @endif
            </p>
        </div>
    @else
        <div class="flex flex-col gap-2.5">
            <p class="text-[15px] font-semibold">{{ $placeName }}</p>
            <p class="font-display text-[26px] font-medium tracking-tight">The weather isn't available right now.</p>
            <p class="text-[15px] text-muted">We'll try again in a moment, or you can search for another place.</p>
        </div>
    @endif
</section>
