<x-layouts.app>
    <header class="flex flex-wrap items-center gap-4">
        <a href="/" class="flex shrink-0 items-center gap-2.5" aria-label="MeteoTech home">
            <x-logo class="size-10" />
            <span class="flex flex-col">
                <span class="font-display text-2xl leading-tight font-bold tracking-tight">MeteoTech</span>
                <span class="text-xs text-muted">Weather thru Technology</span>
            </span>
        </a>
        <livewire:location-search />
        <livewire:unit-toggle />
    </header>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="flex min-w-0 flex-col gap-6">
            <livewire:current-conditions />
            <livewire:hourly-strip />
        </div>
        <livewire:weather-details />
    </div>

    <livewire:daily-list />
</x-layouts.app>
