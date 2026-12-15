@use('App\Weather\Condition')
@props(['condition', 'isDay' => true, 'tinted' => true, 'decorative' => false])

@php
    $icon = match ($condition) {
        Condition::Clear => $isDay ? 'sun' : 'moon',
        Condition::PartlyCloudy, Condition::Cloudy, Condition::Fog => 'cloud',
        Condition::Drizzle, Condition::Rain, Condition::Thunderstorm => 'rain',
        Condition::Snow => 'snow',
        Condition::Unknown => null,
    };

    $colour = match ($icon) {
        'rain', 'snow' => 'text-brand',
        'sun' => 'text-sun',
        default => 'text-muted',
    };
@endphp

@if ($icon)
    <svg {{ $attributes->class([$colour => $tinted]) }} data-icon="{{ $icon }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" @if ($decorative) aria-hidden="true" @else role="img" aria-label="{{ $condition->label() }}" @endif>
        @unless ($decorative)
            <title>{{ $condition->label() }}</title>
        @endunless
        @switch ($icon)
            @case('sun')
                <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                @break
            @case('moon')
                <path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/>
                @break
            @case('cloud')
                <path d="M7 18h10a4 4 0 0 0 .5-7.97A6 6 0 0 0 6.1 11.1 3.5 3.5 0 0 0 7 18z"/>
                @break
            @case('rain')
                <path d="M7 15h10a4 4 0 0 0 .5-7.97A6 6 0 0 0 6.1 8.1 3.5 3.5 0 0 0 7 15z"/><path d="M9 18l-1 3M13 18l-1 3M17 18l-1 3"/>
                @break
            @case('snow')
                <path d="M7 15h10a4 4 0 0 0 .5-7.97A6 6 0 0 0 6.1 8.1 3.5 3.5 0 0 0 7 15z"/><path d="M8.5 19h.01M12 21h.01M15.5 19h.01"/>
                @break
        @endswitch
    </svg>
@elseif (! $decorative)
    <span class="sr-only">{{ $condition->label() }}</span>
@endif
