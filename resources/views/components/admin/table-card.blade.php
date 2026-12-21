@props([
    'title',
    'subtitle' => null,
])

<section {{ $attributes->merge(['class' => 'bg-light-surface dark:bg-dark-surface-container-low rounded-md border border-light-outline-variant dark:border-dark-outline-variant flex flex-col']) }}>
    <header class="p-5 border-b border-light-surface-container dark:border-dark-outline-variant flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="font-headline text-title-lg text-light-on-surface dark:text-dark-on-surface">{{ $title }}</h2>
            @if($subtitle)
                <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($toolbar)
            <div class="flex flex-wrap items-center gap-2.5">
                {{ $toolbar }}
            </div>
        @endisset
    </header>

    <div class="w-full flex-1 overflow-x-auto">
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="px-5 py-3.5 border-t border-light-surface-container dark:border-dark-outline-variant">
            {{ $footer }}
        </footer>
    @endisset
</section>
