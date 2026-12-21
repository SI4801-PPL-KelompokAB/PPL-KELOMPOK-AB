@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-light-primary text-light-on-primary hover:bg-light-primary-container border border-transparent',
        'soft' => 'bg-primary-soft text-on-primary-soft hover:bg-light-secondary-container border border-transparent dark:bg-dark-secondary-container dark:text-dark-on-secondary-container',
        'secondary' => 'bg-light-surface dark:bg-dark-surface-container text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high',
        'danger' => 'bg-light-surface dark:bg-dark-surface-container text-light-error dark:text-dark-error border border-light-error/30 hover:bg-light-error-container dark:hover:bg-dark-error-container',
        'success' => 'bg-light-surface dark:bg-dark-surface-container text-success dark:text-emerald-400 border border-success/30 hover:bg-success-container dark:hover:bg-emerald-950/60',
        default => 'bg-light-primary text-light-on-primary hover:bg-light-primary-container border border-transparent',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-1.5 text-label-md',
        default => 'px-4 py-2 text-label-lg',
    };

    $baseClasses = "inline-flex items-center justify-center gap-2 rounded-bonamu font-body focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary transition-colors duration-state-change cursor-pointer {$variantClasses} {$sizeClasses}";
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </button>
@endif
