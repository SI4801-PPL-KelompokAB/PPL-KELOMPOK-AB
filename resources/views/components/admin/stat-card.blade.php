@props([
    'label',
    'value',
    'subtext' => null,
    'icon' => 'analytics',
    'tone' => 'primary',
    'href' => null,
    'linkLabel' => null,
])

@php
    $iconToneClasses = match ($tone) {
        'success' => 'bg-success-container text-success dark:bg-dark-surface-container-high dark:text-emerald-400',
        'warning' => 'bg-light-tertiary-container text-light-tertiary dark:bg-dark-tertiary-container dark:text-dark-on-tertiary-container',
        default   => 'bg-primary-soft text-light-primary dark:bg-dark-secondary-container dark:text-dark-primary',
    };
@endphp

<article {{ $attributes->merge(['class' => 'h-full bg-light-surface dark:bg-dark-surface-container-low rounded-md border border-light-outline-variant dark:border-dark-outline-variant p-4 flex flex-col justify-between gap-3']) }}>
    <header class="flex items-center justify-between gap-2">
        <h2 class="font-body text-label-sm uppercase tracking-wider text-light-on-surface-variant dark:text-dark-on-surface-variant">
            {{ $label }}
        </h2>
        <span class="inline-flex items-center justify-center w-8 h-8 rounded-bonamu shrink-0 {{ $iconToneClasses }}">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $icon }}</span>
        </span>
    </header>

    <div class="flex flex-col gap-0.5">
        <span class="font-headline text-display-md text-light-on-surface dark:text-dark-on-surface tabular-nums">
            {{ $value }}
        </span>
        @if($subtext)
            <span class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">
                {{ $subtext }}
            </span>
        @endif
    </div>

    @if($href && $linkLabel)
        <footer class="pt-3 border-t border-light-surface-container dark:border-dark-outline-variant">
            <a href="{{ $href }}"
               class="inline-flex items-center gap-1 text-light-primary dark:text-dark-primary hover:text-light-primary-container transition-colors duration-state-change">
                <span class="font-body text-label-md">{{ $linkLabel }}</span>
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_forward</span>
            </a>
        </footer>
    @endif
</article>
