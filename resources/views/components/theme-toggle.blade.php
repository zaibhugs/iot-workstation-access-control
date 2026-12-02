{{--
    Simple light/dark switch. State is handled by resources/js/app.js.
--}}
<button
    type="button"
    data-theme-toggle
    role="switch"
    aria-checked="false"
    {{ $attributes->merge([
        'class' => 'flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-gray-700 transition hover:bg-blue-50 hover:text-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500',
    ]) }}
>
    <span class="flex items-center gap-3">
        <span class="relative flex h-5 w-5 items-center justify-center">
            <x-icon name="moon" data-theme-icon="moon" class="h-5 w-5" />
            <x-icon name="sun" data-theme-icon="sun" class="hidden h-5 w-5" />
        </span>

        <span data-theme-label>Dark mode</span>
    </span>

    <span class="theme-toggle-track relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition" aria-hidden="true">
        <span class="theme-toggle-thumb inline-block h-5 w-5 rounded-full shadow transition-transform"></span>
    </span>
</button>
