{{-- Flash Success Message (supports both 'sukses' and 'success') --}}
@if(session('sukses') || session('success'))
    <div data-alert
         dusk="alert-sukses"
         role="alert"
         class="flex items-start justify-between gap-3 rounded-md border border-success/30 bg-success-container dark:bg-emerald-950/60 px-4 py-3 text-on-success-container dark:text-emerald-200">
        <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[20px] text-success dark:text-emerald-400 shrink-0 icon-filled" aria-hidden="true">check_circle</span>
            <p class="font-body text-body-md font-medium">{{ session('sukses') ?? session('success') }}</p>
        </div>
        <button type="button"
                data-alert-dismiss
                aria-label="Tutup notifikasi"
                class="inline-flex items-center justify-center w-7 h-7 rounded-bonamu text-on-success-container/70 dark:text-emerald-300/70 hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
@endif

{{-- Flash Error Message --}}
@if(session('error'))
    <div data-alert
         role="alert"
         class="flex items-start justify-between gap-3 rounded-md border border-light-error/30 bg-light-error-container dark:bg-dark-error-container px-4 py-3 text-light-on-error-container dark:text-dark-on-error-container">
        <div class="flex items-center gap-2.5">
            <span class="material-symbols-outlined text-[20px] text-light-error dark:text-dark-error shrink-0 icon-filled" aria-hidden="true">error</span>
            <p class="font-body text-body-md font-medium">{{ session('error') }}</p>
        </div>
        <button type="button"
                data-alert-dismiss
                aria-label="Tutup notifikasi"
                class="inline-flex items-center justify-center w-7 h-7 rounded-bonamu hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
@endif

{{-- Validation Errors (keeps exact heading expected by PBI14_AntreanAdminTest) --}}
@if($errors->any())
    <div data-alert
         dusk="alert-error"
         role="alert"
         class="flex items-start justify-between gap-3 rounded-md border border-light-error/30 bg-light-error-container dark:bg-dark-error-container px-4 py-3 text-light-on-error-container dark:text-dark-on-error-container">
        <div class="flex items-start gap-2.5">
            <span class="material-symbols-outlined text-[20px] text-light-error dark:text-dark-error shrink-0 mt-0.5 icon-filled" aria-hidden="true">warning</span>
            <div class="font-body text-body-md">
                <strong class="font-semibold">Terdapat kesalahan pada input:</strong>
                <ul class="mt-1 list-disc list-inside space-y-0.5 text-body-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <button type="button"
                data-alert-dismiss
                aria-label="Tutup pesan error"
                class="inline-flex items-center justify-center w-7 h-7 rounded-bonamu hover:bg-black/5 dark:hover:bg-white/10 cursor-pointer shrink-0">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
    </div>
@endif
