<div x-data="{ open: true }" x-on:click.outside="open = false" x-on:keydown.escape="open = false" class="relative min-w-[260px] flex-[999_1_260px]">
    <div role="search" class="flex h-12 items-center gap-2.5 rounded-full border border-line bg-surface px-4 shadow-sm focus-within:ring-2 focus-within:ring-brand">
        <svg class="size-[18px] shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <label for="location-search" class="sr-only">Search for a city</label>
        <input
            id="location-search"
            type="search"
            wire:model.live.debounce.300ms="query"
            x-on:focus="open = true"
            x-on:click="open = true"
            x-on:input="open = true"
            maxlength="{{ $maxLength }}"
            autocomplete="off"
            placeholder="Search for a city…"
            class="min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-muted"
        >
    </div>

    <div aria-live="polite">
        @error('query')
            <p class="mt-2 px-4 text-sm text-muted">Searches can be up to {{ $maxLength }} characters.</p>
        @enderror

        @if ($notice)
            <p class="mt-2 px-4 text-sm text-muted">{{ $notice }}</p>
        @endif

        @if ($results)
            <p class="sr-only">{{ trans_choice('{1} 1 place found|[2,*] :count places found', count($results)) }}</p>
        @elseif ($searched)
            <p x-show="open" class="mt-2 px-4 text-sm text-muted">No places found. Check the spelling, or try a nearby town.</p>
        @endif
    </div>

    @if ($results)
        <ul x-show="open" aria-label="Places" class="absolute inset-x-0 top-14 z-10 overflow-hidden rounded-3xl border border-line bg-surface py-2 shadow-card">
            @foreach ($results as $index => $result)
                <li wire:key="result-{{ $index }}">
                    <button type="button" wire:click="choose({{ $index }})" class="w-full px-4 py-2.5 text-left hover:bg-brand-soft focus-visible:bg-brand-soft focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand">
                        {{ $result['label'] }}
                    </button>
                </li>
            @endforeach
        </ul>
    @endif
</div>
