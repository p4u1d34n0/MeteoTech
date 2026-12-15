<div role="group" aria-label="Units" class="flex gap-1 rounded-full border border-line bg-line-soft p-1">
    @foreach ($options as $option)
        @php($pressed = $option === $selected)
        <button
            type="button"
            wire:click="choose('{{ $option->value }}')"
            aria-pressed="{{ $pressed ? 'true' : 'false' }}"
            @class([
                'h-10 min-w-[52px] rounded-full font-semibold',
                'bg-surface shadow-sm' => $pressed,
                'text-slate-600 hover:text-ink' => ! $pressed,
            ])
        >°{{ $option->value }}</button>
    @endforeach
</div>
