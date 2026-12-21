@props([
    'href',
    'icon',
    'active' => false,
])

<a href="{{ $href }}"
   @if($active) aria-current="page" @endif
   {{ $attributes->class([
       'flex items-center gap-3 px-3 py-2.5 rounded-bonamu transition-colors duration-state-change focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-primary',
       'bg-primary-soft text-on-primary-soft dark:bg-dark-secondary-container dark:text-dark-on-secondary-container' => $active,
       'text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high hover:text-light-on-surface dark:hover:text-dark-on-surface' => ! $active,
   ]) }}>
    <span class="material-symbols-outlined text-[20px] {{ $active ? 'icon-filled' : '' }}" aria-hidden="true">{{ $icon }}</span>
    <span class="font-body text-label-lg">{{ $slot }}</span>
</a>
