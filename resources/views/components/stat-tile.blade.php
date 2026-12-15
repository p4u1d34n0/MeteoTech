@props(['label', 'value', 'unit' => null, 'detail'])

<div class="flex flex-col justify-center gap-1.5 rounded-3xl border border-line bg-surface p-[18px] shadow-card">
    <span class="text-[13px] font-medium text-muted">{{ $label }}</span>
    <span class="font-display text-[32px] leading-tight font-extrabold">
        {{ $value }}
        @if ($unit)
            <span class="text-[15px] font-semibold">{{ $unit }}</span>
        @endif
    </span>
    <span class="text-[13px] text-muted">{{ $detail }}</span>
</div>
