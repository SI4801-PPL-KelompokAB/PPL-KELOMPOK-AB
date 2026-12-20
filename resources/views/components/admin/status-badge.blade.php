@props([
    'variant' => 'active',
])

@php
    [$pillClasses, $dotClasses] = match ($variant) {
        'active', 'completed', 'success' => [
            'bg-success-container text-on-success-container dark:bg-emerald-950/60 dark:text-emerald-300',
            'bg-success dark:bg-emerald-400',
        ],
        'waiting', 'warning' => [
            'bg-amber-100 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300',
            'bg-amber-600 dark:bg-amber-400',
        ],
        'called', 'info' => [
            'bg-sky-100 text-sky-900 dark:bg-sky-950/60 dark:text-sky-300',
            'bg-sky-600 dark:bg-sky-400',
        ],
        'serving', 'primary' => [
            'bg-primary-soft text-on-primary-soft dark:bg-dark-secondary-container dark:text-dark-on-secondary-container',
            'bg-light-primary dark:bg-dark-primary',
        ],
        'danger', 'error' => [
            'bg-light-error-container text-light-on-error-container dark:bg-dark-error-container dark:text-dark-on-error-container',
            'bg-light-error dark:bg-dark-error',
        ],
        default => [
            'bg-light-surface-container text-light-on-surface-variant dark:bg-dark-surface-container-high dark:text-dark-on-surface-variant',
            'bg-light-outline dark:bg-dark-outline',
        ],
    };
@endphp

<span role="status" {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full font-body text-label-sm {$pillClasses}"]) }}>
    <span class="w-1.5 h-1.5 rounded-full {{ $dotClasses }}" aria-hidden="true"></span>
    <span>{{ $slot }}</span>
</span>
