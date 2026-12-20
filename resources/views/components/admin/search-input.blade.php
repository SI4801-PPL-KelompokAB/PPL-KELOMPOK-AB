@props([
    'id' => null,
    'name' => null,
    'value' => '',
    'placeholder' => 'Cari...',
    'label' => 'Pencarian',
])

<label class="relative flex items-center">
    <span class="sr-only">{{ $label }}</span>
    <span class="material-symbols-outlined text-[18px] text-light-outline dark:text-dark-outline absolute left-3 pointer-events-none" aria-hidden="true">search</span>
    <input type="search"
           @if($id) id="{{ $id }}" @endif
           @if($name) name="{{ $name }}" @endif
           value="{{ $value }}"
           placeholder="{{ $placeholder }}"
           {{ $attributes->merge(['class' => 'w-52 sm:w-56 rounded-bonamu border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface dark:bg-dark-surface-container pl-9 pr-3 py-1.5 font-body text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-outline dark:placeholder:text-dark-outline focus:border-light-primary focus:ring-2 focus:ring-primary-soft focus:outline-none transition-colors duration-state-change']) }}>
</label>
