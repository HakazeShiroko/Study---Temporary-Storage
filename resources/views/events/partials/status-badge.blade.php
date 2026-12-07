@php
    [$label, $class] = match ($status) {
        'open' => ['Open', 'text-bg-success'],
        'almost_full' => ['Almost full', 'text-bg-warning'],
        'waitlist' => ['Waitlist', 'text-bg-secondary'],
        default => ['Status unknown', 'text-bg-light border'],
    };
@endphp
<span class="badge {{ $class }}">{{ $label }}</span>
