@props([
    'title',
    'subtitle' => null,
    'badge' => null,
])

<section {{ $attributes->merge(['class' => 'bg-light-surface dark:bg-dark-surface-container-low rounded-md border border-light-outline-variant dark:border-dark-outline-variant p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4']) }}>
    <div class="flex flex-col gap-1">
        @if($badge)
            <div class="mb-1">{{ $badge }}</div>
        @endif
        <h1 class="font-headline text-headline-lg text-light-on-surface dark:text-dark-on-surface">{{ $title }}</h1>
        @if($subtitle)
            <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</section>
