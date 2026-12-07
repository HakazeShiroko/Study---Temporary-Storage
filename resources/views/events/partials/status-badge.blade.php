@php
    [$label, $class] = match ($availability) {
        'open' => ['Open', 'text-bg-success'],
        'almost_full' => ['Almost full', 'text-bg-warning'],
        'full' => ['Full', 'text-bg-danger'],
        'cancelled' => ['Cancelled', 'text-bg-secondary'],
        'draft' => ['Draft', 'text-bg-light border'],
        default => ['Status unknown', 'text-bg-light border'],
    };
@endphp
<span class="badge {{ $class }}">{{ $label }}</span>
