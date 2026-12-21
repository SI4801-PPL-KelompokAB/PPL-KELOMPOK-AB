@props(['status'])

@php
    // PBI19: warna badge status antrean
    [$warna, $label] = match ($status) {
        'waiting' => ['bg-secondary', 'Menunggu'],
        'called' => ['bg-warning text-dark', 'Dipanggil'],
        'serving' => ['bg-primary', 'Sedang Dilayani'],
        'completed' => ['bg-success', 'Selesai'],
        'skipped' => ['bg-danger', 'Dilewati'],
        default => ['bg-secondary', ucfirst((string) $status)],
    };
@endphp

<span {{ $attributes->merge(['class' => "badge rounded-pill $warna"]) }}>{{ $label }}</span>