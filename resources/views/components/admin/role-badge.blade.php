@props([
    'role' => 'admin',
])

@php
    $normalized = strtolower((string) $role);
    $badgeClasses = match ($normalized) {
        'admin' => 'bg-primary-soft text-on-primary-soft dark:bg-dark-secondary-container dark:text-dark-on-secondary-container',
        'dokter' => 'bg-light-surface-container text-light-on-surface-variant dark:bg-dark-surface-container-high dark:text-dark-on-surface-variant border border-light-outline-variant dark:border-dark-outline-variant',
        default => 'bg-light-surface-container text-light-on-surface-variant dark:bg-dark-surface-container-high dark:text-dark-on-surface-variant',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2 py-0.5 rounded-sm font-body text-label-sm uppercase {$badgeClasses}"]) }}>
    {{ strtoupper($role) }}
</span>
