@extends('layout.app')

@section('title', 'System Settings')

@section('content')

@php
    $categories = [
        'workstation' => [
            'label' => 'Workstation',
            'icon' => 'bolt',
            'description' => 'Client behavior and browser tracking.',
            'children' => [
                'client' => ['label' => 'Client Behavior', 'icon' => 'bolt'],
                'browser' => ['label' => 'Browser Detection', 'icon' => 'globe'],
                'blocked' => ['label' => 'Blocked Domains', 'icon' => 'shield-cross'],
            ],
        ],
        'system' => [
            'label' => 'System',
            'icon' => 'settings',
            'description' => 'Integrations, session policy, and student blocks.',
            'children' => [
                'mis' => ['label' => 'Student Database / API', 'icon' => 'globe'],
                'sessions' => ['label' => 'Sessions', 'icon' => 'clock'],
                'blocked-students' => ['label' => 'Blocked Students', 'icon' => 'lock'],
            ],
        ],
    ];

    $leafKeys = [];
    $leafToCategory = [];
    foreach ($categories as $categoryKey => $category) {
        foreach ($category['children'] as $leafKey => $leaf) {
            $leafKeys[] = $leafKey;
            $leafToCategory[$leafKey] = $categoryKey;
        }
    }

    $requestedTab = (string) (request('tab') ?: old('section') ?: session('active_tab'));
    if ($requestedTab === '' && $errors->hasAny(['student_number', 'rfid_uid', 'expires_at', 'student_blocking_permanent_hint', 'student_blocking_temporary_hint'])) {
        $requestedTab = 'blocked-students';
    }
    $hasExplicitTab = request()->filled('tab')
        || old('section') !== null
        || session('active_tab') !== null
        || $errors->hasAny(['student_number', 'rfid_uid', 'expires_at', 'student_blocking_permanent_hint', 'student_blocking_temporary_hint']);
    if (array_key_exists($requestedTab, $categories)) {
        $activeTab = array_key_first($categories[$requestedTab]['children']);
    } elseif (in_array($requestedTab, $leafKeys, true)) {
        $activeTab = $requestedTab;
    } else {
        $activeTab = 'client';
    }
    $activeCategory = $leafToCategory[$activeTab] ?? 'workstation';

    $timerFields = [
        [
            'name' => 'client_no_presence_timeout_seconds',
            'label' => 'No-Presence Timeout',
            'value' => old('client_no_presence_timeout_seconds', $noPresenceTimeoutSeconds ?? 300),
            'min' => 30,
            'max' => 86400,
            'presets' => [['1 min', 60], ['5 min', 300], ['10 min', 600], ['30 min', 1800]],
            'help' => 'The workstation counts as empty when both the PIR sensor and the keyboard/mouse have been silent for this long. Allowed 30 to 86,400 seconds.',
        ],
        [
            'name' => 'client_inactivity_warning_seconds',
            'label' => 'Warning Countdown',
            'value' => old('client_inactivity_warning_seconds', $inactivityWarningSeconds ?? 120),
            'min' => 10,
            'max' => 3600,
            'presets' => [['30 sec', 30], ['2 min', 120], ['5 min', 300]],
            'help' => 'How long the warning banner stays visible before the client auto-locks after no presence is detected. Allowed 10 to 3,600 seconds.',
        ],
        [
            'name' => 'client_shutdown_grace_seconds',
            'label' => 'Shutdown Grace Period',
            'value' => old('client_shutdown_grace_seconds', $shutdownGraceSeconds ?? 90),
            'min' => 10,
            'max' => 3600,
            'presets' => [['30 sec', 30], ['90 sec', 90], ['3 min', 180]],
            'help' => 'How long the client waits after locking before it shuts down the PC. Allowed 10 to 3,600 seconds.',
        ],
    ];
@endphp


    {{-- Tabs --}}
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900">Settings</h1>
        <p class="mt-1 text-sm text-gray-500">Manage workstation behavior, integrations, and sessions.</p>
    </div>

    <div class="mb-6 flex flex-col gap-3 rounded-2xl border border-gray-100 bg-white p-1.5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-1" role="tablist" aria-label="Settings categories">
            @foreach ($categories as $key => $category)
                <button
                    type="button"
                    role="tab"
                    id="category-{{ $key }}"
                    aria-controls="settings-shell"
                    aria-selected="{{ $activeCategory === $key ? 'true' : 'false' }}"
                    data-settings-category-tab="{{ $key }}"
                    class="inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition {{ $activeCategory === $key ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900' }}"
                >
                    <x-icon :name="$category['icon']" class="h-4 w-4" />
                    {{ $category['label'] }}
                </button>
            @endforeach
        </div>

        <p class="px-3 text-xs text-gray-400">
            Changes save per section.
        </p>
    </div>

    {{-- Settings layout: one shared shell so every category uses identical sizing/spacing. --}}
    <div id="settings-shell" class="flex min-w-0 flex-col gap-4 lg:flex-row lg:items-start">
        <aside class="w-full min-w-0 shrink-0 lg:w-72 xl:w-80">
            <div class="rounded-2xl border border-gray-100 bg-white p-2 shadow-sm lg:sticky lg:top-6">
            <div data-settings-nav="workstation" class="{{ $activeCategory !== 'workstation' ? 'hidden' : '' }}">
                <p class="px-3 pb-2 pt-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-gray-400">Workstation</p>
                <div class="flex flex-col gap-1" role="tablist" aria-label="Workstation sections">
                    <button type="button" role="tab" id="tab-client" aria-controls="panel-client" aria-selected="{{ $activeTab === 'client' ? 'true' : 'false' }}" data-settings-tab="client" data-settings-category="workstation" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition {{ $activeTab === 'client' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon name="bolt" class="h-4 w-4 shrink-0" />
                        <span>Client Behavior</span>
                    </button>
                    <button type="button" role="tab" id="tab-browser" aria-controls="panel-browser" aria-selected="{{ $activeTab === 'browser' ? 'true' : 'false' }}" data-settings-tab="browser" data-settings-category="workstation" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition {{ $activeTab === 'browser' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon name="globe" class="h-4 w-4 shrink-0" />
                        <span>Browser Detection</span>
                    </button>
                    <button type="button" role="tab" id="tab-blocked" aria-controls="panel-blocked" aria-selected="{{ $activeTab === 'blocked' ? 'true' : 'false' }}" data-settings-tab="blocked" data-settings-category="workstation" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition {{ $activeTab === 'blocked' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon name="shield-cross" class="h-4 w-4 shrink-0" />
                        <span>Blocked Domains</span>
                    </button>
                </div>
                <p class="px-3 pb-2 pt-3 text-xs leading-5 text-gray-400">Client behavior, browser tracking, and blocked sites.</p>
            </div>
            <div data-settings-nav="system" class="{{ $activeCategory !== 'system' ? 'hidden' : '' }}">
                <p class="px-3 pb-2 pt-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-gray-400">System</p>
                <div class="flex flex-col gap-1" role="tablist" aria-label="System sections">
                    <button type="button" role="tab" id="tab-mis" aria-controls="panel-mis" aria-selected="{{ $activeTab === 'mis' ? 'true' : 'false' }}" data-settings-tab="mis" data-settings-category="system" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition {{ $activeTab === 'mis' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon name="globe" class="h-4 w-4 shrink-0" />
                        <span>Student Database / API</span>
                    </button>
                    <button type="button" role="tab" id="tab-sessions" aria-controls="panel-sessions" aria-selected="{{ $activeTab === 'sessions' ? 'true' : 'false' }}" data-settings-tab="sessions" data-settings-category="system" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition {{ $activeTab === 'sessions' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon name="clock" class="h-4 w-4 shrink-0" />
                        <span>Sessions</span>
                    </button>
                    <button type="button" role="tab" id="tab-blocked-students" aria-controls="panel-blocked-students" aria-selected="{{ $activeTab === 'blocked-students' ? 'true' : 'false' }}" data-settings-tab="blocked-students" data-settings-category="system" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition {{ $activeTab === 'blocked-students' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}">
                        <x-icon name="lock" class="h-4 w-4 shrink-0" />
                        <span>Blocked Students</span>
                    </button>
                </div>
                <p class="px-3 pb-2 pt-3 text-xs leading-5 text-gray-400">Integrations, session policy, and student blocks.</p>
            </div>
            </div>
        </aside>

        <div class="min-w-0 w-full flex-1 space-y-6">
    {{-- =========================================================
        CLIENT BEHAVIOR
    ========================================================== --}}
    <section
        id="panel-client"
        role="tabpanel"
        aria-labelledby="tab-client"
        data-settings-panel="client"
        class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm @if ($activeTab !== 'client') hidden @endif"
    >

        <form
            method="POST"
            action="{{ route('settings.update') }}"
            class="p-6 sm:p-9"
        >

            @csrf

            @method('PUT')

            <input type="hidden" name="section" value="client">


            <div class="mb-8 flex items-start gap-4">

                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"
                >
                    <x-icon name="bolt" class="h-5 w-5" />
                </div>


                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Power &amp; Idle
                    </h2>

                    <p class="mt-1 max-w-xl text-sm leading-6 text-gray-500">
                        Delivered to every workstation client at app start. Each client keeps the last copy,
                        so it still works while the server is offline.
                    </p>

                </div>

            </div>


            <div class="space-y-7">

                @foreach ($timerFields as $field)

                    <div>

                        <label
                            for="{{ $field['name'] }}"
                            class="mb-2.5 block text-sm font-semibold text-gray-900"
                        >
                            {{ $field['label'] }}
                            <span class="text-red-500">*</span>
                        </label>


                        <div class="relative max-w-md">

                            <div
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5"
                            >
                                <x-icon name="clock" class="h-5 w-5 text-gray-400" />
                            </div>


                            <input
                                type="number"
                                id="{{ $field['name'] }}"
                                name="{{ $field['name'] }}"
                                min="{{ $field['min'] }}"
                                max="{{ $field['max'] }}"
                                step="1"
                                value="{{ $field['value'] }}"
                                required
                                class="block w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-11 pr-24 text-sm font-semibold text-gray-900 transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                            >


                            <div
                                class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4"
                            >
                                <span
                                    class="rounded-lg bg-gray-100 px-2 py-1 text-xs font-medium text-gray-500"
                                >
                                    seconds
                                </span>
                            </div>

                        </div>


                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">

                            @foreach ($field['presets'] as [$presetLabel, $presetValue])

                                <button
                                    type="button"
                                    data-preset-target="{{ $field['name'] }}"
                                    data-preset-value="{{ $presetValue }}"
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-[11px] font-medium text-gray-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700"
                                >
                                    {{ $presetLabel }}
                                </button>

                            @endforeach


                            <span
                                class="ml-1 text-[11px] font-medium text-gray-400"
                                data-seconds-hint="{{ $field['name'] }}"
                            ></span>

                        </div>


                        @error($field['name'])

                            <p class="mt-2 text-xs font-medium text-red-600">
                                {{ $message }}
                            </p>

                        @enderror


                        <p class="mt-2 max-w-xl text-xs leading-5 text-gray-400">
                            {{ $field['help'] }}
                        </p>

                    </div>

                @endforeach

            </div>


            <div class="mt-8 border-t border-gray-100 pt-7">

                <label
                    for="client_admin_pin"
                    class="mb-2.5 block text-sm font-semibold text-gray-900"
                >
                    Admin PIN (server-managed)
                </label>

                <div class="relative max-w-md">
                    <input
                        type="text"
                        id="client_admin_pin"
                        name="client_admin_pin"
                        value="{{ old('client_admin_pin', $adminPin ?? '') }}"
                        maxlength="50"
                        autocomplete="off"
                        placeholder="Leave blank to use the local/client PIN"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm font-semibold text-gray-900 transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                @error('client_admin_pin')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                <p class="mt-2 max-w-xl text-xs leading-5 text-gray-400">
                    When set, this PIN is pushed to all workstation clients and cached for offline use.
                    Leave blank to fall back to the PIN configured locally on each client/agent.
                </p>

            </div>


            <div class="mt-6 border-t border-gray-100 pt-7">

                <div class="flex items-start justify-between gap-4 rounded-2xl border border-gray-100 bg-gray-50/40 p-5">
                    <div>
                        <p class="text-sm font-semibold text-gray-900">Disable Task Manager</p>
                        <p class="mt-1 max-w-xl text-xs leading-5 text-gray-500">The access agent applies this machine-wide so students cannot end the client process. Leave it off if staff need Task Manager on this PC.</p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center self-start">
                        <input type="hidden" name="client_disable_task_manager" value="0">
                        <input type="checkbox" id="client_disable_task_manager" name="client_disable_task_manager" value="1" class="peer sr-only" @checked(old('client_disable_task_manager', $disableTaskManager ?? false))>
                        <div class="relative h-7 w-12 shrink-0 rounded-full bg-gray-200 transition peer-checked:bg-blue-600 after:absolute after:left-[2px] after:top-[2px] after:h-6 after:w-6 after:rounded-full after:bg-white after:shadow-sm after:transition after:content-[''] peer-checked:after:translate-x-5 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-100"></div>
                    </label>
                </div>


                @error('client_disable_task_manager')

                    <p class="mt-2 text-xs font-medium text-red-600">
                        {{ $message }}
                    </p>

                @enderror

            </div>


            <p class="mt-6 max-w-2xl text-xs leading-5 text-gray-400">
                Changes apply the next time each workstation client app starts. The client keeps the last
                downloaded copy, so these timers still work if the server is briefly offline.
            </p>


            <div
                class="mt-8 flex flex-col gap-3 border-t border-gray-100 pt-6 sm:flex-row sm:items-center sm:justify-between"
            >

                <p class="text-xs text-gray-400">
                    Applies to every workstation client on its next start.
                </p>


                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100"
                >
                    <x-icon name="save-floppy" class="h-5 w-5" />

                    Save Client Behavior
                </button>

            </div>

        </form>

    </section>

    {{-- =========================================================
        BROWSER DETECTION RULES
    ========================================================== --}}
    <section
        id="panel-browser"
        role="tabpanel"
        aria-labelledby="tab-browser"
        data-settings-panel="browser"
        class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm @if ($activeTab !== 'browser') hidden @endif"
    >

        <div class="flex flex-col gap-4 p-6 sm:flex-row sm:items-start sm:justify-between sm:p-9">

            <div class="flex items-start gap-4">

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <x-icon name="globe" class="h-5 w-5" />
                </div>

                <div>
                    <h2 class="text-lg font-bold text-gray-900">Browser Detection</h2>
                    <p class="mt-1 max-w-xl text-sm leading-6 text-gray-500">
                        Visited-site tracking reads the active domain from each browser. Map process names to a
                        browser family here so renamed browsers are detected without a code update.
                    </p>
                </div>

            </div>


            <form method="POST" action="{{ route('settings.browser-rules.reset') }}" onsubmit="return confirm('Reset all browser detection rules to the built-in Edge and Chrome defaults?');">
                @csrf
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 hover:text-gray-900">
                    <x-icon name="refresh" class="h-4 w-4" />
                    Reset Defaults
                </button>
            </form>

        </div>


        {{-- Add rule --}}
        <div class="border-t border-gray-100 px-6 py-6 sm:px-9">

            <h3 class="text-sm font-semibold text-gray-900">Add detection rule</h3>

            <form method="POST" action="{{ route('settings.browser-rules.store') }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-12">

                @csrf

                <div class="sm:col-span-3">
                    <label for="new_rule_display_name" class="mb-1.5 block text-xs font-semibold text-gray-600">Browser name</label>
                    <input
                        id="new_rule_display_name"
                        name="display_name"
                        type="text"
                        value="{{ old('display_name') }}"
                        maxlength="50"
                        required
                        placeholder="Edge"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="sm:col-span-2">
                    <label for="new_rule_family" class="mb-1.5 block text-xs font-semibold text-gray-600">Family</label>
                    <select
                        id="new_rule_family"
                        name="family"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                        @foreach (\App\Models\BrowserDetectionRule::FAMILIES as $family)
                            <option value="{{ $family }}" @selected(old('family', 'chromium') === $family)>{{ ucfirst($family) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-4">
                    <label for="new_rule_processes" class="mb-1.5 block text-xs font-semibold text-gray-600">Process names</label>
                    <input
                        id="new_rule_processes"
                        name="process_names"
                        type="text"
                        value="{{ old('process_names') }}"
                        maxlength="1000"
                        required
                        placeholder="msedge, msxedgex"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 font-mono text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="sm:col-span-1">
                    <label for="new_rule_sort" class="mb-1.5 block text-xs font-semibold text-gray-600">Order</label>
                    <input
                        id="new_rule_sort"
                        name="sort_order"
                        type="number"
                        min="0"
                        max="1000"
                        value="{{ old('sort_order', 30) }}"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="flex items-end sm:col-span-2">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add
                    </button>
                </div>

                <p class="text-xs leading-5 text-gray-400 sm:col-span-12">
                    Comma or newline separated. The <span class="font-mono">.exe</span> suffix is optional and names are stored lowercase.
                    Chromium covers Edge, Chrome, and other Chromium browsers; Firefox uses its own reader.
                </p>

            </form>

        </div>


        {{-- Existing rules --}}
        <div class="border-t border-gray-100 px-6 pb-6 pt-6 sm:px-9 sm:pb-9">

            <h3 class="mb-4 text-sm font-semibold text-gray-900">Configured rules</h3>

            <div class="space-y-3">

                @forelse ($browserRules as $rule)

                    <div class="rounded-2xl border border-gray-100 bg-gray-50/40 p-4 sm:p-5">

                        <form method="POST" action="{{ route('settings.browser-rules.update', $rule) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-12">

                            @csrf
                            @method('PUT')

                            <div class="sm:col-span-3">
                                <label for="rule_{{ $rule->id }}_name" class="mb-1.5 block text-xs font-semibold text-gray-600">Browser name</label>
                                <input
                                    id="rule_{{ $rule->id }}_name"
                                    name="display_name"
                                    type="text"
                                    value="{{ old('display_name', $rule->display_name) }}"
                                    maxlength="50"
                                    required
                                    class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="rule_{{ $rule->id }}_family" class="mb-1.5 block text-xs font-semibold text-gray-600">Family</label>
                                <select
                                    id="rule_{{ $rule->id }}_family"
                                    name="family"
                                    class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                                >
                                    @foreach (\App\Models\BrowserDetectionRule::FAMILIES as $family)
                                        <option value="{{ $family }}" @selected($rule->family === $family)>{{ ucfirst($family) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm:col-span-4">
                                <label for="rule_{{ $rule->id }}_processes" class="mb-1.5 block text-xs font-semibold text-gray-600">Process names</label>
                                <input
                                    id="rule_{{ $rule->id }}_processes"
                                    name="process_names"
                                    type="text"
                                    value="{{ old('process_names', $rule->process_names) }}"
                                    maxlength="1000"
                                    required
                                    class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 font-mono text-sm text-gray-900 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                                >
                            </div>

                            <div class="sm:col-span-1">
                                <label for="rule_{{ $rule->id }}_sort" class="mb-1.5 block text-xs font-semibold text-gray-600">Order</label>
                                <input
                                    id="rule_{{ $rule->id }}_sort"
                                    name="sort_order"
                                    type="number"
                                    min="0"
                                    max="1000"
                                    value="{{ old('sort_order', $rule->sort_order) }}"
                                    class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                                >
                            </div>

                            <div class="flex items-end sm:col-span-2">
                                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                                    <x-icon name="save-floppy" class="h-4 w-4" />
                                    Save
                                </button>
                            </div>

                            <label class="flex cursor-pointer items-center gap-2 text-xs font-medium text-gray-600 sm:col-span-12">
                                <input type="hidden" name="is_enabled" value="0">
                                <input type="checkbox" name="is_enabled" value="1" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" @checked(old('is_enabled', $rule->is_enabled))>
                                Enabled (included in the client config)
                            </label>

                        </form>

                        <form method="POST" action="{{ route('settings.browser-rules.destroy', $rule) }}" class="mt-3 border-t border-gray-200/70 pt-3 text-right" onsubmit="return confirm('Remove the {{ $rule->display_name }} detection rule?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                                <x-icon name="trash" class="h-4 w-4" />
                                Delete
                            </button>
                        </form>

                    </div>

                @empty

                    <div class="rounded-2xl border border-dashed border-gray-200 px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">No browser detection rules</p>
                        <p class="mt-1 text-xs text-gray-400">Add a rule above or reset to the built-in Edge and Chrome defaults.</p>
                    </div>

                @endforelse

            </div>

            <p class="mt-4 max-w-2xl text-xs leading-5 text-gray-400">
                Rules reach clients on the next config refresh. If the server is unreachable, the client keeps using its
                last downloaded rules, then its built-in defaults.
            </p>

        </div>

    </section>



    {{-- =========================================================
        BLOCKED DOMAINS
    ========================================================== --}}
    <section
        id="panel-blocked"
        role="tabpanel"
        aria-labelledby="tab-blocked"
        data-settings-panel="blocked"
        class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm @if ($activeTab !== 'blocked') hidden @endif"
    >

        <div class="flex flex-col gap-4 p-6 sm:flex-row sm:items-start sm:justify-between sm:p-9">

            <div class="flex items-start gap-4">

                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                    <x-icon name="shield-cross" class="h-5 w-5" />
                </div>

                <div>
                    <h2 class="text-lg font-bold text-gray-900">Blocked Domains</h2>
                    <p class="mt-1 max-w-xl text-sm leading-6 text-gray-500">
                        Domains in this list are blocked on student workstations during an active session.
                        Enter a domain only (for example, <span class="font-mono">youtube.com</span>).
                    </p>
                </div>

            </div>

        </div>


        <div class="border-t border-gray-100 px-6 py-6 sm:px-9">

            <h3 class="text-sm font-semibold text-gray-900">Add blocked domain</h3>

            <form method="POST" action="{{ route('settings.blocked-domains.store') }}" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-12">

                @csrf
                <input type="hidden" name="tab" value="blocked">

                <div class="sm:col-span-5">
                    <label for="new_blocked_domain" class="mb-1.5 block text-xs font-semibold text-gray-600">Domain</label>
                    <input
                        id="new_blocked_domain"
                        name="domain"
                        type="text"
                        value="{{ old('tab') === 'blocked' ? old('domain') : '' }}"
                        maxlength="255"
                        required
                        placeholder="youtube.com"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 font-mono text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="sm:col-span-4">
                    <label for="new_blocked_note" class="mb-1.5 block text-xs font-semibold text-gray-600">Note (optional)</label>
                    <input
                        id="new_blocked_note"
                        name="note"
                        type="text"
                        value="{{ old('tab') === 'blocked' ? old('note') : '' }}"
                        maxlength="255"
                        placeholder="Social media / video"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="flex items-end sm:col-span-1">
                    <label class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium text-gray-700">
                        <input
                            type="checkbox"
                            name="is_enabled"
                            value="1"
                            @checked(old('tab') !== 'blocked' || old('is_enabled', '1') == '1')
                            class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        >
                        On
                    </label>
                </div>

                <div class="flex items-end sm:col-span-2">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <x-icon name="plus" class="h-4 w-4" />
                        Add
                    </button>
                </div>

            </form>

            @if ($errors->any() && old('tab') === 'blocked')
                <p class="mt-3 text-sm text-red-600">{{ $errors->first() }}</p>
            @endif

        </div>


        <div class="border-t border-gray-100 px-6 py-6 sm:px-9">

            <h3 class="text-sm font-semibold text-gray-900">Block page</h3>
            <p class="mt-1 text-xs leading-5 text-gray-500">When a blocked domain is detected, the client redirects the browser to this page. Leave URL blank to use the built-in page.</p>

            <form method="POST" action="{{ route('settings.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="section" value="blocked">

                <div>
                    <label for="blocked_page_url" class="mb-1.5 block text-xs font-semibold text-gray-600">Block page URL (optional)</label>
                    <input id="blocked_page_url" name="blocked_page_url" type="url" value="{{ old('blocked_page_url', $blockedPageUrl ?? '') }}" maxlength="500" placeholder="{{ url('/blocked') }}"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 font-mono text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50">
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="blocked_page_title" class="mb-1.5 block text-xs font-semibold text-gray-600">Page title</label>
                        <input id="blocked_page_title" name="blocked_page_title" type="text" value="{{ old('blocked_page_title', $blockedPageTitle ?? 'Access Blocked') }}" maxlength="120"
                            class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50">
                    </div>
                    <div>
                        <label for="blocked_page_message" class="mb-1.5 block text-xs font-semibold text-gray-600">Page message</label>
                        <input id="blocked_page_message" name="blocked_page_message" type="text" value="{{ old('blocked_page_message', $blockedPageMessage ?? '') }}" maxlength="500"
                            class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                        <x-icon name="save-floppy" class="h-4 w-4" />
                        Save Block Page
                    </button>
                </div>
            </form>

        </div>

        <div class="border-t border-gray-100 px-6 py-6 sm:px-9">

            <div class="mb-4 flex items-center justify-between gap-4">
                <h3 class="text-sm font-semibold text-gray-900">Current blocked domains</h3>
                <p class="text-xs text-gray-400">{{ $blockedDomains->count() }} {{ \Illuminate\Support\Str::plural('domain', $blockedDomains->count()) }}</p>
            </div>

            <div class="space-y-4">

                @forelse ($blockedDomains as $blockedDomain)

                    <div class="rounded-2xl border border-gray-200 bg-gray-50/40 p-4">

                        <form method="POST" action="{{ route('settings.blocked-domains.update', $blockedDomain) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-12">

                            @csrf
                            @method('PUT')
                            <input type="hidden" name="tab" value="blocked">

                            <div class="sm:col-span-5">
                                <label for="blocked_{{ $blockedDomain->id }}_domain" class="mb-1.5 block text-xs font-semibold text-gray-600">Domain</label>
                                <input
                                    id="blocked_{{ $blockedDomain->id }}_domain"
                                    name="domain"
                                    type="text"
                                    value="{{ old('domain', $blockedDomain->domain) }}"
                                    maxlength="255"
                                    required
                                    class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 font-mono text-sm text-gray-900 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                                >
                            </div>

                            <div class="sm:col-span-4">
                                <label for="blocked_{{ $blockedDomain->id }}_note" class="mb-1.5 block text-xs font-semibold text-gray-600">Note</label>
                                <input
                                    id="blocked_{{ $blockedDomain->id }}_note"
                                    name="note"
                                    type="text"
                                    value="{{ old('note', $blockedDomain->note) }}"
                                    maxlength="255"
                                    placeholder="Optional note"
                                    class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                                >
                            </div>

                            <div class="flex items-end sm:col-span-1">
                                <label class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm font-medium text-gray-700">
                                    <input type="hidden" name="is_enabled" value="0">
                                    <input
                                        type="checkbox"
                                        name="is_enabled"
                                        value="1"
                                        @checked((bool) old('is_enabled', $blockedDomain->is_enabled))
                                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    >
                                    On
                                </label>
                            </div>

                            <div class="flex items-end sm:col-span-2">
                                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100">
                                    <x-icon name="save-floppy" class="h-4 w-4" />
                                    Save
                                </button>
                            </div>

                        </form>

                        <form method="POST" action="{{ route('settings.blocked-domains.destroy', $blockedDomain) }}" class="mt-3 border-t border-gray-200/70 pt-3 text-right" onsubmit="return confirm('Remove {{ $blockedDomain->domain }} from the blocked domains list?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-500 transition hover:text-red-700">
                                <x-icon name="trash" class="h-3.5 w-3.5" />
                                Remove domain
                            </button>
                        </form>

                    </div>

                @empty

                    <div class="rounded-2xl border border-dashed border-gray-200 px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">No blocked domains</p>
                        <p class="mt-1 text-xs text-gray-400">Add a domain above to block it on student workstations during an active session.</p>
                    </div>

                @endforelse

            </div>

            <p class="mt-4 max-w-2xl text-xs leading-5 text-gray-400">
                Blocked domains take effect on the next client config refresh. Domain matching is normalized (lowercase, host only, no path/query).
            </p>

        </div>

    </section>
    {{-- =========================================================
        MIS / LIBRARY API
    ========================================================== --}}
    <section
        id="panel-mis"
        role="tabpanel"
        aria-labelledby="tab-mis"
        data-settings-panel="mis"
        class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm @if ($activeTab !== 'mis') hidden @endif"
    >

        <form
            method="POST"
            action="{{ route('settings.update') }}"
            class="p-6 sm:p-9"
        >

            @csrf

            @method('PUT')

            <input type="hidden" name="section" value="mis">


            <div class="mb-8 flex items-start gap-4">

                <div
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600"
                >
                    <x-icon name="globe" class="h-5 w-5" />
                </div>


                <div>

                    <h2 class="text-lg font-bold text-gray-900">
                        Student Database Connection / API
                    </h2>

                    <p class="mt-1 max-w-xl text-sm leading-6 text-gray-500">
                        API address used for RFID student lookups against the specified student database (for example, University ISA).
                    </p>

                </div>

            </div>


            <div>

                <label
                    for="student_api_url"
                    class="mb-2.5 block text-sm font-semibold text-gray-900"
                >
                    MIS / Library API URL
                    <span class="text-red-500">*</span>
                </label>


                <div class="relative">

                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5"
                    >
                        <x-icon name="link" class="h-5 w-5 text-gray-400" />
                    </div>


                    <input
                        type="text"
                        inputmode="url"
                        id="student_api_url"
                        name="student_api_url"
                        value="{{ old('student_api_url', $studentApiUrl ?? '') }}"
                        required
                        placeholder="https://uisa.learning-commons.site"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-11 pr-4 text-sm text-gray-900 placeholder-gray-400 transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >

                </div>


                @error('student_api_url')

                    <p class="mt-2 text-xs font-medium text-red-600">
                        {{ $message }}
                    </p>

                @enderror


                <p class="mt-2 text-xs leading-5 text-gray-400">
                    Base address of the student database. If you paste a full endpoint containing <span class="font-mono">{cardId}</span>, it will be used as-is.
                </p>

            </div>

            <div>
                <label
                    for="student_api_path"
                    class="mb-2.5 block text-sm font-semibold text-gray-900"
                >
                    Student Lookup Path
                    <span class="text-red-500">*</span>
                </label>

                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                        <x-icon name="hash" class="h-5 w-5 text-gray-400" />
                    </div>

                    <input
                        type="text"
                        id="student_api_path"
                        name="student_api_path"
                        value="{{ old('student_api_path', $studentApiPath ?? '/api/students/{cardId}') }}"
                        required
                        placeholder="/api/students/{cardId}"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-11 pr-4 font-mono text-sm text-gray-900 placeholder-gray-400 transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                @error('student_api_path')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                <p class="mt-2 text-xs leading-5 text-gray-400">
                    Use <span class="font-mono">{cardId}</span> where the scanned RFID/card UID should be inserted. Example: <span class="font-mono">/api/students/{cardId}</span>.
                </p>
            </div>

            <div>
                <label for="mis_api_key" class="mb-2.5 block text-sm font-semibold text-gray-900">
                    API Key <span class="font-normal text-gray-400">(optional)</span>
                </label>

                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                        <x-icon name="lock" class="h-5 w-5 text-gray-400" />
                    </div>

                    <input
                        type="password"
                        id="mis_api_key"
                        name="mis_api_key"
                        value="{{ old('mis_api_key', $studentApiKey ?? '') }}"
                        autocomplete="off"
                        placeholder="Leave blank if not required"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-11 pr-12 text-sm text-gray-900 placeholder-gray-400 transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >

                    <button
                        type="button"
                        id="mis_api_key_toggle"
                        class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 transition hover:text-gray-600"
                        aria-label="Show API key"
                    >
                        <x-icon name="eye" class="h-5 w-5" data-eye-open />
                        <x-icon name="eye-off" class="hidden h-5 w-5" data-eye-off />
                    </button>
                </div>

                @error('mis_api_key')
                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror

                <p class="mt-2 text-xs leading-5 text-gray-400">
                    Leave blank if the student database does not require an API key. Saved value overrides <span class="font-mono">MIS_API_KEY</span> from <span class="font-mono">.env</span>.
                </p>
            </div>


            <div class="mt-8 rounded-2xl border border-blue-100 bg-blue-50/70 p-5">

                <div class="flex gap-3">

                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600 shadow-sm"
                    >
                        <x-icon name="information-circle" class="h-5 w-5" />
                    </div>


                    <div>

                        <p class="text-xs font-semibold text-blue-800">
                            Current endpoint
                        </p>

                        <p class="mt-1.5 break-all text-xs leading-5 text-blue-700">
                            <span class="font-mono">{{ $currentEndpoint ?? '—' }}</span>
                        </p>

                        <p class="mt-1.5 max-w-xl text-xs leading-5 text-blue-700">
                            This is what RFID scans use right now. A blank saved value falls
                            back to <span class="font-mono">MIS_API_BASE_URL</span> in
                            <span class="font-mono">.env</span>.
                        </p>

                    </div>

                </div>

            </div>


            <div
                class="mt-8 flex flex-col gap-3 border-t border-gray-100 pt-6 sm:flex-row sm:items-center sm:justify-between"
            >

                <p class="text-xs text-gray-400">
                    Takes effect immediately for new RFID lookups.
                </p>


                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100"
                >
                    <x-icon name="save-floppy" class="h-5 w-5" />

                    Save API Settings
                </button>

            </div>

        </form>

        <div class="border-t border-gray-100 px-6 pb-6 pt-6 sm:px-9 sm:pb-9">
            <div class="rounded-2xl border border-gray-200 bg-gray-50/60 p-5">
                <div class="mb-4 flex items-start gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600 shadow-sm">
                        <x-icon name="link" class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900">Test RFID Lookup</h3>
                        <p class="mt-1 text-xs leading-5 text-gray-500">Test the currently configured Student Database endpoint by entering an RFID card UID.</p>
                    </div>
                </div>

                <form id="mis-test-form" method="POST" action="{{ route('settings.test-mis-lookup') }}" class="flex flex-col gap-3 sm:flex-row">
                    @csrf
                    <div class="min-w-0 flex-1">
                        <label for="mis_test_uid" class="sr-only">RFID UID</label>
                        <input
                            id="mis_test_uid"
                            name="uid"
                            type="text"
                            value="{{ old('mis_test_uid', session('mis_test_result.uid')) }}"
                            placeholder="Enter RFID card UID, e.g. 01020304"
                            class="block w-full rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-900 placeholder-gray-400 transition focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                            required
                        >
                    </div>
                    <button id="mis-test-submit" type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-70">
                        <svg data-spinner class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span data-label>Test Lookup</span>
                    </button>
                </form>

                @php
                    $misTest = session('mis_test_result');
                @endphp
                @if($misTest)
                    <div class="mt-4 rounded-xl border {{ $misTest['ok'] ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50' }} p-4 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $misTest['ok'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ $misTest['ok'] ? 'Student Found' : 'Lookup Failed' }}
                            </span>
                            <span class="text-xs text-gray-500">UID: <span class="font-mono">{{ $misTest['uid'] }}</span></span>
                        </div>
                        @if($misTest['ok'] && is_array($misTest['student']))
                            <div class="mt-3 grid gap-2 text-gray-700 sm:grid-cols-2">
                                <div><span class="text-gray-500">Student No:</span> <span class="font-medium">{{ $misTest['student']['studentNumber'] ?? '' }}</span></div>
                                <div><span class="text-gray-500">Card No:</span> <span class="font-medium font-mono">{{ $misTest['student']['cardId'] ?? '' }}</span></div>
                                <div class="sm:col-span-2"><span class="text-gray-500">Name:</span> <span class="font-medium">{{ trim(($misTest['student']['lastName'] ?? '') . ', ' . ($misTest['student']['firstName'] ?? '') . ' ' . ($misTest['student']['middleName'] ?? '')) }}</span></div>
                                <div><span class="text-gray-500">Course:</span> <span class="font-medium">{{ $misTest['student']['course'] ?? '' }}</span></div>
                                <div><span class="text-gray-500">Sex:</span> <span class="font-medium">{{ $misTest['student']['sex'] ?? '' }}</span></div>
                            </div>
                        @else
                            <p class="mt-3 text-amber-800">{{ $misTest['reason'] ?: 'Unknown error.' }}</p>
                        @endif
                        <p class="mt-3 break-all text-xs text-gray-500">Endpoint: <span class="font-mono">{{ $misTest['endpoint'] }}</span></p>
                    </div>
                @endif
            </div>
        </div>

    </section>

    {{-- =========================================================
        SESSIONS
    ========================================================== --}}
    <section
        id="panel-sessions"
        role="tabpanel"
        aria-labelledby="tab-sessions"
        data-settings-panel="sessions"
        class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm @if ($activeTab !== 'sessions') hidden @endif"
    >

        <form
            method="POST"
            action="{{ route('settings.update') }}"
            class="p-6 sm:p-9"
        >

            @csrf

            @method('PUT')

            <input type="hidden" name="section" value="sessions">

            <div class="mb-8 flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <x-icon name="clock" class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Session Settings</h2>
                    <p class="mt-1 max-w-xl text-sm leading-6 text-gray-500">
                        Manage how student sessions are limited across workstations and how inactive sessions are cleaned up automatically.
                    </p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-2xl border border-gray-100 bg-gray-50/40 p-5 sm:p-6">
                    <div class="mb-5">
                        <p class="text-sm font-semibold text-gray-900">Student Session Limit</p>
                        <p class="mt-1 text-sm leading-6 text-gray-500">Control how many workstations the same student/card can use at the same time.</p>
                    </div>

                    <div class="flex flex-col gap-4 rounded-xl border border-gray-100 bg-white p-4 sm:flex-row sm:items-start sm:justify-between sm:p-5">
                        <div class="max-w-xl">
                            <p class="text-sm font-medium text-gray-900">Limit student to 1 PC session</p>
                            <p class="mt-1 text-sm leading-6 text-gray-500">When enabled, the same student/card can only be active on one PC at a time.</p>
                        </div>
                        <label class="inline-flex cursor-pointer items-center gap-3 self-start">
                            <span id="student_single_session_only_label" class="text-sm font-medium text-gray-600">{{ old('student_single_session_only', $studentSingleSessionOnly ?? true) ? 'On' : 'Off' }}</span>
                            <input type="hidden" name="student_single_session_only" value="0">
                            <input id="student_single_session_only" name="student_single_session_only" type="checkbox" value="1" class="peer sr-only" {{ old('student_single_session_only', $studentSingleSessionOnly ?? true) ? 'checked' : '' }}>
                            <div class="relative h-7 w-12 rounded-full bg-gray-200 transition peer-checked:bg-blue-600 after:absolute after:left-[2px] after:top-[2px] after:h-6 after:w-6 after:rounded-full after:bg-white after:shadow-sm after:transition after:content-[''] peer-checked:after:translate-x-5 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-blue-100"></div>
                        </label>
                    </div>

                    <div id="student_max_concurrent_sessions_wrap" class="{{ old('student_single_session_only', $studentSingleSessionOnly ?? true) ? 'hidden' : '' }} mt-4 rounded-xl border border-gray-100 bg-white p-4 sm:p-5">
                        <label for="student_max_concurrent_sessions" class="mb-2 block text-sm font-medium text-gray-900">Max PCs per student/card</label>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <input type="hidden" id="student_max_concurrent_sessions_value" name="student_max_concurrent_sessions" value="{{ old('student_max_concurrent_sessions', $studentMaxConcurrentSessions ?? 2) }}">
                            <input
                                id="student_max_concurrent_sessions"
                                type="number"
                                min="2"
                                max="50"
                                value="{{ old('student_max_concurrent_sessions', ($studentMaxConcurrentSessions ?? 2) === 0 ? 2 : ($studentMaxConcurrentSessions ?? 2)) }}"
                                class="block w-full max-w-[180px] rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 outline-none transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                            >
                            <label class="inline-flex cursor-pointer items-center gap-2 text-sm text-gray-600">
                                <input id="student_max_concurrent_sessions_unlimited" type="checkbox" {{ (string) old('student_max_concurrent_sessions', $studentMaxConcurrentSessions ?? 2) === '0' ? 'checked' : '' }} class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                Unlimited
                            </label>
                        </div>
                        <p class="mt-2 text-xs leading-5 text-gray-400">Minimum 2 PCs, or select Unlimited.</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-gray-50/40 p-5 sm:p-6">
                    <div class="mb-5">
                        <p class="text-sm font-semibold text-gray-900">Stale Session Cleanup</p>
                        <p class="mt-1 text-sm leading-6 text-gray-500">Automatically close sessions when a workstation stops reporting a heartbeat.</p>
                    </div>

                    <div class="rounded-xl border border-gray-100 bg-white p-4 sm:p-5">
                        <label
                            for="stale_session_minutes"
                            class="mb-2.5 block text-sm font-medium text-gray-900"
                        >
                            Stale Session Threshold
                            <span class="text-red-500">*</span>
                        </label>

                        <div class="relative max-w-md">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                                <x-icon name="clock" class="h-5 w-5 text-gray-400" />
                            </div>

                            <input
                                type="number"
                                id="stale_session_minutes"
                                name="stale_session_minutes"
                                min="1"
                                max="1440"
                                step="1"
                                value="{{ old('stale_session_minutes', $staleSessionMinutes ?? 5) }}"
                                required
                                class="block w-full rounded-xl border border-gray-200 bg-gray-50 py-3 pl-11 pr-24 text-sm font-semibold text-gray-900 transition focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                            >

                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                <span class="rounded-lg bg-gray-100 px-2 py-1 text-xs font-medium text-gray-500">
                                    minutes
                                </span>
                            </div>
                        </div>

                        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                            @foreach ([['3 min', 3], ['5 min', 5], ['10 min', 10]] as [$presetLabel, $presetValue])
                                <button
                                    type="button"
                                    data-preset-target="stale_session_minutes"
                                    data-preset-value="{{ $presetValue }}"
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1 text-[11px] font-medium text-gray-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700"
                                >
                                    {{ $presetLabel }}
                                </button>
                            @endforeach
                        </div>

                        @error('stale_session_minutes')
                            <p class="mt-2 text-xs font-medium text-red-600">
                                {{ $message }}
                            </p>
                        @enderror

                        <p class="mt-2 max-w-xl text-xs leading-5 text-gray-400">
                            The workstation client sends a heartbeat every 60 seconds. Five minutes tolerates short network drops while clearing ghost sessions quickly. Allowed 1 to 1,440 minutes.
                        </p>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex flex-col gap-3 border-t border-gray-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-gray-400">
                    Changes apply on the next session check.
                </p>

                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100"
                >
                    <x-icon name="save-floppy" class="h-5 w-5" />
                    Save Session Settings
                </button>
            </div>

        </form>

    </section>

    {{-- =========================================================
        BLOCKED STUDENTS
    ========================================================== --}}
    <section
        id="panel-blocked-students"
        role="tabpanel"
        aria-labelledby="tab-blocked-students"
        data-settings-panel="blocked-students"
        class="overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm @if ($activeTab !== 'blocked-students') hidden @endif"
    >
        {{-- Blocking Rules --}}
        <form
            method="POST"
            action="{{ route('settings.update') }}"
            class="p-6 sm:p-9"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="section" value="blocked-students">

            <div class="mb-6 flex items-start gap-4">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <x-icon name="lock" class="h-5 w-5" />
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">Student Blocking Rules</h2>
                    <p class="mt-1 max-w-xl text-sm leading-6 text-gray-500">
                        Block specific students or RFID cards from signing into workstations. Active rules are enforced by the API and synced to desktop clients via <span class="font-mono">/api/device/config</span>.
                    </p>
                </div>
            </div>

            <div class="space-y-4 rounded-2xl border border-gray-100 bg-gray-50/40 p-5 sm:p-6">
                <label class="flex cursor-pointer items-start justify-between gap-4 rounded-xl border border-gray-100 bg-white p-4">
                    <div>
                        <p class="text-sm font-medium text-gray-900">Enforce student blocking</p>
                        <p class="mt-1 text-xs leading-5 text-gray-500">
                            When enabled, blocked students are denied on scan and sent to clients for local checking. Disable to pause all blocks without deleting the list.
                        </p>
                    </div>
                    <input type="hidden" name="student_blocking_enabled" value="0">
                    <input
                        type="checkbox"
                        name="student_blocking_enabled"
                        value="1"
                        class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                        @checked(old('student_blocking_enabled', $studentBlockingEnabled))
                    >
                </label>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="student_blocking_permanent_hint" class="mb-1.5 block text-xs font-semibold text-gray-600">Permanent block message (client)</label>
                        <input
                            id="student_blocking_permanent_hint"
                            name="student_blocking_permanent_hint"
                            type="text"
                            maxlength="255"
                            value="{{ old('student_blocking_permanent_hint', $studentBlockingPermanentHint) }}"
                            placeholder="{{ \App\Services\ClientSettings::DEFAULT_STUDENT_BLOCKING_PERMANENT_HINT }}"
                            class="block w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                        >
                        @error('student_blocking_permanent_hint')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="student_blocking_temporary_hint" class="mb-1.5 block text-xs font-semibold text-gray-600">Temporary block message (client)</label>
                        <input
                            id="student_blocking_temporary_hint"
                            name="student_blocking_temporary_hint"
                            type="text"
                            maxlength="255"
                            value="{{ old('student_blocking_temporary_hint', $studentBlockingTemporaryHint) }}"
                            placeholder="{{ \App\Services\ClientSettings::DEFAULT_STUDENT_BLOCKING_TEMPORARY_HINT }}"
                            class="block w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-50"
                        >
                        @error('student_blocking_temporary_hint')
                            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex justify-end pt-1">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100"
                    >
                        <x-icon name="save-floppy" class="h-4 w-4" />
                        Save Blocking Rules
                    </button>
                </div>
            </div>
        </form>

        {{-- Submenu: Permanent vs Temporary --}}
        <div class="border-t border-gray-100 bg-gray-50/40 px-6 py-4 sm:px-9">
            @php
                $activeBlockSubtab = old('block_type', $blockSubtab ?? 'permanent');
                if (! in_array($activeBlockSubtab, ['permanent', 'temporary'], true)) {
                    $activeBlockSubtab = 'permanent';
                }
            @endphp
            <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 shadow-sm" role="tablist" aria-label="Blocked student duration">
                <a
                    href="{{ route('settings.index', ['tab' => 'blocked-students', 'block_subtab' => 'permanent']) }}#blocked-students"
                    role="tab"
                    aria-selected="{{ $activeBlockSubtab === 'permanent' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition {{ $activeBlockSubtab === 'permanent' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}"
                >
                    <span>Permanent</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $activeBlockSubtab === 'permanent' ? 'bg-blue-500/70 text-white' : 'bg-gray-100 text-gray-600' }}">
                        {{ $permanentBlockedCount ?? 0 }}
                    </span>
                </a>
                <a
                    href="{{ route('settings.index', ['tab' => 'blocked-students', 'block_subtab' => 'temporary']) }}#blocked-students"
                    role="tab"
                    aria-selected="{{ $activeBlockSubtab === 'temporary' ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition {{ $activeBlockSubtab === 'temporary' ? 'bg-blue-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}"
                >
                    <span>Temporary</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $activeBlockSubtab === 'temporary' ? 'bg-blue-500/70 text-white' : 'bg-gray-100 text-gray-600' }}">
                        {{ $temporaryBlockedCount ?? 0 }}
                    </span>
                </a>
            </div>
        </div>

        {{-- Add Blocked Student --}}
        <div class="border-t border-gray-100 px-6 py-6 sm:px-9">
            <h3 class="mb-4 text-sm font-semibold text-gray-900">
                {{ $activeBlockSubtab === 'temporary' ? 'Add temporary blocked student' : 'Add permanent blocked student' }}
            </h3>

            <form
                method="POST"
                action="{{ route('settings.blocked-students.store') }}"
                class="grid grid-cols-1 gap-4 sm:grid-cols-12"
            >
                @csrf
                <input type="hidden" name="section" value="blocked-students">
                <input type="hidden" name="block_type" value="{{ $activeBlockSubtab }}">
                <input type="hidden" name="block_subtab" value="{{ $activeBlockSubtab }}">

                <div class="{{ $activeBlockSubtab === 'temporary' ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                    <label for="block_student_number" class="mb-1.5 block text-xs font-semibold text-gray-600">Student Number</label>
                    <input
                        id="block_student_number"
                        name="student_number"
                        type="text"
                        maxlength="100"
                        value="{{ old('student_number') }}"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="{{ $activeBlockSubtab === 'temporary' ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                    <label for="block_rfid_uid" class="mb-1.5 block text-xs font-semibold text-gray-600">RFID Card UID</label>
                    <input
                        id="block_rfid_uid"
                        name="rfid_uid"
                        type="text"
                        maxlength="100"
                        value="{{ old('rfid_uid') }}"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 font-mono text-sm uppercase text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="{{ $activeBlockSubtab === 'temporary' ? 'sm:col-span-3' : 'sm:col-span-4' }}">
                    <label for="block_student_name" class="mb-1.5 block text-xs font-semibold text-gray-600">Student Name </label>
                    <input
                        id="block_student_name"
                        name="student_name"
                        type="text"
                        maxlength="150"
                        value="{{ old('student_name') }}"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                @if ($activeBlockSubtab === 'temporary')
                    <div class="sm:col-span-3">
                        <label for="block_expires_at" class="mb-1.5 block text-xs font-semibold text-gray-600">Expires At <span class="text-red-500">*</span></label>
                        <input
                            id="block_expires_at"
                            name="expires_at"
                            type="datetime-local"
                            value="{{ old('expires_at') }}"
                            required
                            class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                        >
                    </div>
                @endif

                <div class="sm:col-span-3">
                    <label for="block_reason" class="mb-1.5 block text-xs font-semibold text-gray-600">Reason</label>
                    <input
                        id="block_reason"
                        name="reason"
                        type="text"
                        maxlength="255"
                        value="{{ old('reason') }}"
                        placeholder="e.g. Unreturned equipment or policy violation"
                        class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50"
                    >
                </div>

                <div class="flex items-end sm:col-span-2">
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100"
                    >
                        <x-icon name="plus" class="h-4 w-4" />
                        Block
                    </button>
                </div>

                @if ($errors->has('student_number') || $errors->has('rfid_uid') || $errors->has('expires_at'))
                    <div class="space-y-1 text-xs font-medium text-red-600 sm:col-span-12">
                        @error('student_number')<p>{{ $message }}</p>@enderror
                        @error('expires_at')<p>{{ $message }}</p>@enderror
                    </div>
                @endif

                <p class="text-xs leading-5 text-gray-400 sm:col-span-12">
                    @if ($activeBlockSubtab === 'temporary')
                        Provide a Student Number, an RFID Card UID, or both, along with when the temporary block expires.
                    @else
                        Provide a Student Number, an RFID Card UID, or both. Permanent blocks stay active until manually unblocked or removed.
                    @endif
                </p>
            </form>
        </div>

        {{-- Paginated Blocked Students List --}}
        <div class="border-t border-gray-100 px-6 pb-6 pt-6 sm:px-9 sm:pb-9">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">
                        {{ $activeBlockSubtab === 'temporary' ? 'Temporary blocked student' : 'Permanent blocked student' }}
                        <span class="ml-10 rounded-full bg-gray-100 px-2 py-0.5 text-xs font-small text-gray-600">
                            {{ $blockedStudents->total() }}
                        </span>
                    </h3>
                </div>

                <form method="GET" action="{{ route('settings.index') }}" class="flex items-center gap-2">
                    <input type="hidden" name="tab" value="blocked-students">
                    <input type="hidden" name="block_subtab" value="{{ $activeBlockSubtab }}">
                    <div class="relative">
                        <input
                            type="text"
                            name="blocked_search"
                            value="{{ $blockedSearch }}"
                            placeholder="Search student or UID..."
                            class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2 pl-3 pr-8 text-xs text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-50 sm:w-56"
                        >
                    </div>
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">
                        <x-icon name="search" class="h-3.5 w-3.5" />
                        Search
                    </button>
                    @if ($blockedSearch !== '')
                        <a href="{{ route('settings.index', ['tab' => 'blocked-students', 'block_subtab' => $activeBlockSubtab]) }}#blocked-students" class="text-xs font-medium text-gray-500 hover:text-gray-700">
                            Clear
                        </a>
                    @endif
                </form>
            </div>

            <div class="space-y-3">
                @forelse ($blockedStudents as $blocked)
                    @php
                        $isExpired = $blocked->isExpired();
                        $statusLabel = ! $blocked->is_active ? 'Paused' : ($isExpired ? 'Expired' : 'Active');
                        $statusClass = ! $blocked->is_active
                            ? 'bg-gray-100 text-gray-600'
                            : ($isExpired ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700');
                    @endphp

                    <div class="flex flex-col gap-3 rounded-2xl border border-gray-100 bg-gray-50/40 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                                @if ($blocked->student_name)
                                    <span class="text-sm font-semibold text-gray-900">{{ $blocked->student_name }}</span>
                                @endif
                                @if ($blocked->student_number)
                                    <span class="rounded-lg bg-white px-2 py-0.5 text-xs font-medium text-gray-700 ring-1 ring-gray-200/80">
                                        No: {{ $blocked->student_number }}
                                    </span>
                                @endif
                                @if ($blocked->rfid_uid)
                                    <span class="rounded-lg bg-white px-2 py-0.5 font-mono text-xs font-medium text-gray-700 ring-1 ring-gray-200/80">
                                        UID: {{ $blocked->rfid_uid }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-gray-600">
                                {{ $blocked->effectiveReason() }}
                            </p>

                            <p class="text-[11px] text-gray-400">
                                Added {{ $blocked->created_at?->diffForHumans() }}
                                @if ($blocked->expires_at)
                                    &middot; Expires {{ $blocked->expires_at->format('M j, Y g:i A') }}
                                @endif
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2">
                            <form method="POST" action="{{ route('settings.blocked-students.update', $blocked) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="toggle_only" value="1">
                                <input type="hidden" name="block_subtab" value="{{ $activeBlockSubtab }}">
                                <input type="hidden" name="blocked_page" value="{{ $blockedStudents->currentPage() }}">
                                <input type="hidden" name="blocked_search" value="{{ $blockedSearch }}">
                                <button type="submit" class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:bg-gray-50">
                                    {{ $blocked->is_active ? 'Unblock' : 'Re-block' }}
                                </button>
                            </form>

                            @php
                                $removeLabel = $blocked->student_name
                                    ?: ($blocked->student_number ?: $blocked->rfid_uid);
                                $removeAction = route('settings.blocked-students.destroy', array_filter([
                                    'blockedStudent' => $blocked,
                                    'block_subtab' => $activeBlockSubtab,
                                    'blocked_page' => $blockedStudents->currentPage(),
                                    'blocked_search' => $blockedSearch !== '' ? $blockedSearch : null,
                                ], fn ($value) => $value !== null));
                            @endphp
                            <button
                                type="button"
                                onclick="openGlobalConfirmModal({
                                    action: @js($removeAction),
                                    method: 'DELETE',
                                    type: 'delete',
                                    title: 'Remove Blocked Student',
                                    message: @js('Are you sure you want to remove ' . $removeLabel . ' from the blocked students list?'),
                                    btnText: 'Remove'
                                })"
                                class="inline-flex items-center gap-1 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                            >
                                <x-icon name="trash" class="h-4 w-4" />
                                Remove
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-gray-200 px-5 py-10 text-center">
                        <p class="text-sm font-semibold text-gray-700">
                            {{ $activeBlockSubtab === 'temporary' ? 'No temporary blocked students' : 'No permanent blocked students' }}
                        </p>
                        <p class="mt-1 text-xs text-gray-400">
                            {{ $blockedSearch !== '' ? 'No blocked students matched your search.' : 'Add a student number or RFID card UID above to block workstation access.' }}
                        </p>
                    </div>
                @endforelse
            </div>

            @if ($blockedStudents->hasPages())
                <div class="mt-5 border-t border-gray-100 pt-4">
                    {{ $blockedStudents->links() }}
                </div>
            @endif
        </div>
    </section>

        </div>
    </div>
<script>
    (function () {
        const alerts = document.querySelectorAll('[data-alert-dismiss]');

        alerts.forEach((button) => {
            button.addEventListener('click', () => {
                const alert = document.getElementById(button.dataset.dismissAlert);
                if (alert) alert.remove();
            });
        });

        const categoryTabs = Array.from(document.querySelectorAll('[data-settings-category-tab]'));
        const categoryNavs = Array.from(document.querySelectorAll('[data-settings-nav]'));
        const leafTabs = Array.from(document.querySelectorAll('[data-settings-tab]'));
        const leafPanels = Array.from(document.querySelectorAll('[data-settings-panel]'));

        function leafKeysForCategory(category) {
            return leafTabs
                .filter((tab) => tab.dataset.settingsCategory === category)
                .map((tab) => tab.dataset.settingsTab);
        }

        function categoryForLeaf(name) {
            const tab = leafTabs.find((item) => item.dataset.settingsTab === name);
            return tab ? tab.dataset.settingsCategory : null;
        }

        function activateLeaf(name, focusTab = false) {
            const category = categoryForLeaf(name);
            if (!category) return;

            const allowedLeaves = leafKeysForCategory(category);
            const leaf = allowedLeaves.includes(name) ? name : allowedLeaves[0];
            if (!leaf) return;

            categoryTabs.forEach((tab) => {
                const active = tab.dataset.settingsCategoryTab === category;
                tab.classList.toggle('bg-blue-600', active);
                tab.classList.toggle('text-white', active);
                tab.classList.toggle('shadow-sm', active);
                tab.classList.toggle('text-gray-500', !active);
                tab.classList.toggle('hover:bg-gray-50', !active);
                tab.classList.toggle('hover:text-gray-900', !active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.tabIndex = active ? 0 : -1;
            });

            categoryNavs.forEach((nav) => {
                nav.classList.toggle('hidden', nav.dataset.settingsNav !== category);
            });

            leafTabs.forEach((tab) => {
                const inCategory = tab.dataset.settingsCategory === category;
                const active = tab.dataset.settingsTab === leaf;
                tab.classList.toggle('bg-blue-600', active);
                tab.classList.toggle('text-white', active);
                tab.classList.toggle('shadow-sm', active);
                tab.classList.toggle('text-gray-600', !active);
                tab.classList.toggle('hover:bg-gray-50', !active);
                tab.classList.toggle('hover:text-gray-900', !active);
                tab.setAttribute('aria-selected', active ? 'true' : 'false');
                tab.tabIndex = (inCategory && active) ? 0 : -1;
                if (active && focusTab) tab.focus();
            });

            leafPanels.forEach((panel) => {
                panel.classList.toggle('hidden', panel.dataset.settingsPanel !== leaf);
            });

            if (window.location.hash !== '#' + leaf) {
                history.replaceState(null, '', '#' + leaf);
            }
        }

        function activateCategory(category, focusTab = false) {
            const leaves = leafKeysForCategory(category);
            if (leaves.length === 0) return;

            const current = leafTabs.find((tab) => tab.dataset.settingsCategory === category && tab.getAttribute('aria-selected') === 'true');
            activateLeaf((current && current.dataset.settingsTab) || leaves[0], focusTab);
        }

        categoryTabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateCategory(tab.dataset.settingsCategoryTab));

            tab.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
                event.preventDefault();
                const offset = event.key === 'ArrowRight' ? 1 : -1;
                const next = (index + offset + categoryTabs.length) % categoryTabs.length;
                activateCategory(categoryTabs[next].dataset.settingsCategoryTab, true);
            });
        });

        leafTabs.forEach((tab) => {
            tab.addEventListener('click', () => activateLeaf(tab.dataset.settingsTab));

            tab.addEventListener('keydown', (event) => {
                if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
                event.preventDefault();
                const siblings = leafKeysForCategory(tab.dataset.settingsCategory);
                const index = siblings.indexOf(tab.dataset.settingsTab);
                if (index < 0) return;
                const offset = event.key === 'ArrowDown' ? 1 : -1;
                const next = (index + offset + siblings.length) % siblings.length;
                activateLeaf(siblings[next], true);
            });
        });

        document.querySelectorAll('[data-preset-target]').forEach((chip) => {
            chip.addEventListener('click', () => {
                const input = document.getElementById(chip.dataset.presetTarget);
                if (!input) return;

                input.value = chip.dataset.presetValue;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        document.querySelectorAll('[data-seconds-hint]').forEach((hint) => {
            const input = document.getElementById(hint.dataset.secondsHint);
            if (!input) return;

            const update = () => {
                const seconds = Number.parseInt(input.value, 10);

                if (!Number.isFinite(seconds) || seconds <= 0) {
                    hint.textContent = '';
                    return;
                }

                hint.textContent = seconds >= 60
                    ? '= ' + (Math.round((seconds / 60) * 10) / 10) + ' min'
                    : '= ' + seconds + ' s';
            };

            input.addEventListener('input', update);
            update();
        });

        const apiKeyInput = document.getElementById('mis_api_key');
        const apiKeyToggle = document.querySelector('[data-toggle-password="mis_api_key"]');

        if (apiKeyInput && apiKeyToggle) {
            apiKeyToggle.addEventListener('click', () => {
                const show = apiKeyInput.type === 'password';
                apiKeyInput.type = show ? 'text' : 'password';
                apiKeyToggle.setAttribute('aria-label', show ? 'Hide API key' : 'Show API key');
                apiKeyToggle.querySelector('[data-eye-open]')?.classList.toggle('hidden', show);
                apiKeyToggle.querySelector('[data-eye-off]')?.classList.toggle('hidden', !show);
            });
        }

        const misTestForm = document.getElementById('mis-test-form');
        const misTestSubmit = document.getElementById('mis-test-submit');
        if (misTestForm && misTestSubmit) {
            misTestForm.addEventListener('submit', () => {
                if (misTestSubmit.disabled) return;
                misTestSubmit.disabled = true;
                misTestSubmit.querySelector('[data-spinner]')?.classList.remove('hidden');
                const label = misTestSubmit.querySelector('[data-label]');
                if (label) label.textContent = 'Testing...';
            });
        }

        const hash = window.location.hash.replace('#', '');
        const leafNames = leafTabs.map((tab) => tab.dataset.settingsTab);
        const categoryNames = categoryTabs.map((tab) => tab.dataset.settingsCategoryTab);
        const requested = @json($activeTab);
        const hasExplicitTab = @json($hasExplicitTab);

        if (hasExplicitTab && leafNames.includes(requested)) {
            activateLeaf(requested);
        } else if (leafNames.includes(hash)) {
            activateLeaf(hash);
        } else if (categoryNames.includes(hash)) {
            activateCategory(hash);
        } else if (leafNames.includes(requested)) {
            activateLeaf(requested);
        } else {
            activateLeaf('client');
        }
    })();
</script>

@endsection
