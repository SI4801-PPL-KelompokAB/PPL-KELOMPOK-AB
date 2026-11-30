@props([
    'id',
    'title',
    'subtitle' => null,
    'maxWidth' => 'max-w-md',
])

<div id="{{ $id }}"
     data-modal
     role="dialog"
     aria-modal="true"
     aria-hidden="true"
     aria-labelledby="{{ $id }}-title"
     class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-light-inverse-surface/40 dark:bg-black/60">
    <div class="w-full {{ $maxWidth }} rounded-md bg-light-surface dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-6 flex flex-col gap-5 shadow-lg">
        <header class="flex items-start justify-between gap-4">
            <div>
                <h3 id="{{ $id }}-title" class="font-headline text-title-lg text-light-on-surface dark:text-dark-on-surface">
                    {{ $title }}
                </h3>
                @if($subtitle)
                    <p class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                        {{ $subtitle }}
                    </p>
                @endif
            </div>
            <button type="button"
                    data-modal-close="{{ $id }}"
                    aria-label="Tutup modal"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-bonamu text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high cursor-pointer">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
        </header>

        <div>
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex items-center justify-end gap-2.5 pt-2">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
