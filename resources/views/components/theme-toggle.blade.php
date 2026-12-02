{{--
    Simple light/dark mode button. State is handled by resources/js/app.js.
    The icon and label show the action, not the current theme.
--}}
<button
    type="button"
    data-theme-toggle
    aria-pressed="false"
    title="Switch to dark mode"
    {{ $attributes->merge([
        'class' => 'flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-gray-700 transition hover:bg-blue-50 hover:text-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-500',
    ]) }}
>
    <span class="relative flex h-5 w-5 shrink-0 items-center justify-center">
        <x-icon name="moon" data-theme-icon="moon" class="h-5 w-5" />
        <x-icon name="sun" data-theme-icon="sun" class="h-5 w-5" />
    </span>

    <span data-theme-label>Dark mode</span>
</button>
