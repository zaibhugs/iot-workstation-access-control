<?php

namespace App\Http\Controllers;

use App\Models\BlockedStudent;
use App\Models\BlockedDomain;
use App\Models\BrowserDetectionRule;
use App\Services\ClientSettings;
use App\Services\MisSettings;
use App\Services\MisStudentLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function __construct(
        private MisSettings $mis,
        private ClientSettings $clientSettings,
        private MisStudentLookup $misLookup
    ) {}

    /*
    |--------------------------------------------------------------------------
    | Settings Page
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $settings = DB::table('system_settings')
            ->pluck('value', 'key');

        // Show the value that is actually in use: the saved override when
        // present, otherwise the MIS_API_BASE_URL fallback from .env.
        $studentApiUrl = $this->mis->baseUrl();
        $studentApiPath = $this->mis->studentPath();
        $studentApiKey = $this->mis->apiKey();

        // Resolved endpoint with the {cardId} placeholder kept visible.
        $currentEndpoint = $this->mis->endpointFor();

        $staleSessionMinutes =
            (int) $settings->get(
                'stale_session_minutes',
                5
            );

        // Clamped client behavior values (same payload the devices receive).
        $client = $this->clientSettings->all();

        $noPresenceTimeoutSeconds = $client['no_presence_timeout_seconds'];
        $inactivityWarningSeconds = $client['inactivity_warning_seconds'];
        $shutdownGraceSeconds = $client['shutdown_grace_seconds'];
        $disableTaskManager = $client['disable_task_manager'];
        $adminPin = $client['admin_pin'] ?? '';
        $studentSingleSessionOnly = (string) $settings->get('student_single_session_only', '1') !== '0';
        $studentMaxConcurrentSessions = (int) $settings->get('student_max_concurrent_sessions', 2);
        if ($studentMaxConcurrentSessions < 0) {
            $studentMaxConcurrentSessions = 0;
        }
        if ($studentMaxConcurrentSessions === 1) {
            $studentMaxConcurrentSessions = 2;
        }

        $browserRules = BrowserDetectionRule::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $studentBlockingEnabled = $client['student_blocking_enabled'];
        $studentBlockingPermanentHint = $client['student_blocking_permanent_hint'];
        $studentBlockingTemporaryHint = $client['student_blocking_temporary_hint'];

        $blockedSearch = trim((string) $request->query('blocked_search', ''));
        $blockSubtab = (string) ($request->query('block_subtab') ?: session('block_subtab') ?: 'permanent');
        if (! in_array($blockSubtab, ['permanent', 'temporary'], true)) {
            $blockSubtab = 'permanent';
        }

        $permanentBlockedCount = BlockedStudent::query()->whereNull('expires_at')->count();
        $temporaryBlockedCount = BlockedStudent::query()->whereNotNull('expires_at')->count();

        $blockedStudents = BlockedStudent::query()
            ->when($blockSubtab === 'permanent', fn ($query) => $query->whereNull('expires_at'))
            ->when($blockSubtab === 'temporary', fn ($query) => $query->whereNotNull('expires_at'))
            ->when($blockedSearch !== '', function ($query) use ($blockedSearch): void {
                $like = '%'.$blockedSearch.'%';
                $query->where(function ($q) use ($like): void {
                    $q->where('student_number', 'like', $like)
                        ->orWhere('rfid_uid', 'like', $like)
                        ->orWhere('student_name', 'like', $like)
                        ->orWhere('reason', 'like', $like);
                });
            })
            ->latest('id')
            ->paginate(5, ['*'], 'blocked_page')
            ->appends([
                'tab' => 'blocked-students',
                'block_subtab' => $blockSubtab,
                'blocked_search' => $blockedSearch !== '' ? $blockedSearch : null,
            ]);

        $blockedDomains = BlockedDomain::query()
            ->orderBy('domain')
            ->get();

        $blockedPageUrl = (string) $settings->get('blocked_page_url', '');
        $blockedPageTitle = (string) $settings->get('blocked_page_title', 'Access Blocked');
        $blockedPageMessage = (string) $settings->get('blocked_page_message', 'The website you’re trying to access may be restricted or may violate acceptable use guidelines.');

        return view(
            'admin.settings.index',
            compact(
                'studentApiUrl',
                'studentApiPath',
                'studentApiKey',
                'currentEndpoint',
                'staleSessionMinutes',
                'noPresenceTimeoutSeconds',
                'inactivityWarningSeconds',
                'shutdownGraceSeconds',
                'disableTaskManager',
                'adminPin',
                'studentSingleSessionOnly',
                'studentMaxConcurrentSessions',
                'browserRules',
                'studentBlockingEnabled',
                'studentBlockingPermanentHint',
                'studentBlockingTemporaryHint',
                'blockedStudents',
                'blockedSearch',
                'blockSubtab',
                'permanentBlockedCount',
                'temporaryBlockedCount',
                'blockedDomains',
                'blockedPageUrl',
                'blockedPageTitle',
                'blockedPageMessage'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Save Settings
    |--------------------------------------------------------------------------
    */

    public function update(Request $request)
    {
        // Each tab posts its own section. A request without a section keeps
        // the original behaviour: validate and save every section at once.
        $section = $request->input('section');

        if (! in_array($section, ['client', 'mis', 'sessions', 'blocked-students', 'blocked'], true)) {
            $section = null;
        }

        $rules = [];

        if ($section === null || $section === 'mis') {
            $rules['student_api_url'] = [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $url = trim((string) $value);
                    $urlForValidation = str_replace(['{cardId}', '{cardNo}'], 'SAMPLE_CARD_ID', $url);
                    if (filter_var($urlForValidation, FILTER_VALIDATE_URL) === false) {
                        $fail('The student database URL must be a valid URL.');
                    }
                },
            ];

            $rules['student_api_path'] = [
                'required',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $path = trim((string) $value);
                    if ($path === '') {
                        $fail('The student lookup path is required.');

                        return;
                    }
                    if (! str_contains($path, '{cardId}') && ! str_contains($path, '{cardNo}')) {
                        $fail('The student lookup path must include {cardId} or {cardNo}.');

                        return;
                    }
                    if (preg_match('/\s/', $path)) {
                        $fail('The student lookup path must not contain spaces.');
                    }
                },
            ];

            $rules['mis_api_key'] = [
                'nullable',
                'string',
                'max:500',
            ];
        }

        if ($section === null || $section === 'sessions') {
            $rules['stale_session_minutes'] = [
                'required',
                'integer',
                'min:1',
                'max:1440',
            ];

            $rules['student_single_session_only'] = [
                'nullable',
                'boolean',
            ];

            $rules['student_max_concurrent_sessions'] = [
                'nullable',
                'integer',
                'min:0',
                'max:50',
            ];
        }

        if ($section === null || $section === 'blocked') {
            $rules['blocked_page_url'] = ['nullable', 'string', 'max:500'];
            $rules['blocked_page_title'] = ['nullable', 'string', 'max:120'];
            $rules['blocked_page_message'] = ['nullable', 'string', 'max:500'];
        }

        if ($section === null || $section === 'client') {
            $rules['client_no_presence_timeout_seconds'] = [
                'required',
                'integer',
                'min:'.ClientSettings::MIN_NO_PRESENCE,
                'max:'.ClientSettings::MAX_NO_PRESENCE,
            ];

            $rules['client_inactivity_warning_seconds'] = [
                'required',
                'integer',
                'min:'.ClientSettings::MIN_WARNING,
                'max:'.ClientSettings::MAX_WARNING,
            ];

            $rules['client_shutdown_grace_seconds'] = [
                'required',
                'integer',
                'min:'.ClientSettings::MIN_GRACE,
                'max:'.ClientSettings::MAX_GRACE,
            ];

            $rules['client_disable_task_manager'] = [
                'nullable',
                'boolean',
            ];

            // Server-managed admin PIN for all clients (cached offline). Blank = unset (use local PIN).
            $rules['client_admin_pin'] = [
                'nullable',
                'string',
                'max:50',
            ];
        }

        if ($section === null || $section === 'blocked-students') {
            $rules['student_blocking_enabled'] = [
                'nullable',
                'boolean',
            ];

            $rules['student_blocking_permanent_hint'] = [
                'nullable',
                'string',
                'max:255',
            ];

            $rules['student_blocking_temporary_hint'] = [
                'nullable',
                'string',
                'max:255',
            ];
        }

        $validated = $request->validate($rules);

        $values = [];

        if (array_key_exists('student_api_url', $validated)) {
            $values['student_api_url'] = trim($validated['student_api_url']);
        }

        if (array_key_exists('student_api_path', $validated)) {
            $path = trim((string) $validated['student_api_path']);
            if ($path !== '' && ! str_starts_with($path, '/') && ! str_starts_with($path, 'http://') && ! str_starts_with($path, 'https://')) {
                $path = '/'.$path;
            }
            $values['student_api_path'] = $path;
        }

        if ($section === null || $section === 'mis') {
            $values['mis_api_key'] = trim((string) $request->input('mis_api_key', ''));
        }

        if (array_key_exists('stale_session_minutes', $validated)) {
            $values['stale_session_minutes'] = (string) $validated['stale_session_minutes'];
        }

        if ($section === null || $section === 'blocked') {
            $blockedPageUrl = trim((string) $request->input('blocked_page_url', ''));
            if ($blockedPageUrl !== '' && filter_var($blockedPageUrl, FILTER_VALIDATE_URL) === false) {
                return redirect()
                    ->route('settings.index', ['tab' => 'blocked'])
                    ->withErrors(['blocked_page_url' => 'The blocked page URL must be a valid URL.'])
                    ->withInput();
            }
            $values['blocked_page_url'] = $blockedPageUrl;
            $values['blocked_page_title'] = trim((string) $request->input('blocked_page_title', ''));
            $values['blocked_page_message'] = trim((string) $request->input('blocked_page_message', ''));
        }

        if ($section === null || $section === 'sessions') {
            $singleOnly = $request->boolean('student_single_session_only');
            $maxSessions = (int) $request->input('student_max_concurrent_sessions', 2);
            if ($maxSessions < 0) {
                $maxSessions = 0;
            }
            if (! $singleOnly && $maxSessions === 1) {
                $maxSessions = 2;
            }

            $values['student_single_session_only'] = $singleOnly ? '1' : '0';
            $values['student_max_concurrent_sessions'] = (string) $maxSessions;
        }

        if (array_key_exists('client_no_presence_timeout_seconds', $validated)) {
            $values[ClientSettings::NO_PRESENCE_KEY] = (string) $validated['client_no_presence_timeout_seconds'];
        }

        if (array_key_exists('client_inactivity_warning_seconds', $validated)) {
            $values[ClientSettings::WARNING_KEY] = (string) $validated['client_inactivity_warning_seconds'];
        }

        if (array_key_exists('client_shutdown_grace_seconds', $validated)) {
            $values[ClientSettings::GRACE_KEY] = (string) $validated['client_shutdown_grace_seconds'];
        }

        if ($section === null || $section === 'client') {
            $values[ClientSettings::TASK_MANAGER_KEY] =
                $request->boolean('client_disable_task_manager') ? '1' : '0';

            $values[ClientSettings::ADMIN_PIN_KEY] = trim((string) $request->input('client_admin_pin', ''));
        }

        if ($section === null || $section === 'blocked-students') {
            $values[ClientSettings::STUDENT_BLOCKING_ENABLED_KEY] =
                $request->boolean('student_blocking_enabled') ? '1' : '0';

            $values[ClientSettings::STUDENT_BLOCKING_PERMANENT_HINT_KEY] = trim((string) $request->input('student_blocking_permanent_hint', ''));
            $values[ClientSettings::STUDENT_BLOCKING_TEMPORARY_HINT_KEY] = trim((string) $request->input('student_blocking_temporary_hint', ''));
        }

        DB::transaction(function () use ($values) {

            foreach ($values as $key => $value) {

                DB::table('system_settings')
                    ->updateOrInsert(
                        [
                            'key' => $key,
                        ],
                        [
                            'value' => $value,

                            'updated_at' => now(),

                            'created_at' => now(),
                        ]
                    );

            }

        });

        $tab = $section ?? 'client';

        $messages = [
            'client' => 'Client behavior settings saved for every connected workstation client.',
            'mis' => 'MIS / UISA API settings saved.',
            'sessions' => 'Session cleanup settings saved.',
            'blocked-students' => 'Student blocking rules saved for every connected workstation client.',
            'blocked' => 'Blocked domain settings saved.',
        ];

        return redirect()
            ->route('settings.index', ['tab' => $tab])
            ->withFragment($tab)
            ->with('active_tab', $tab)
            ->with('success', $messages[$tab]);
    }

    public function testMisLookup(Request $request)
    {
        $validated = $request->validate([
            'uid' => ['required', 'string', 'max:64'],
        ]);

        $uid = trim((string) $validated['uid']);
        [$student, $reason] = $this->misLookup->lookup($uid);

        $result = [
            'uid' => $uid,
            'ok' => $student !== null,
            'student' => $student,
            'reason' => $reason,
            'endpoint' => $this->mis->endpointFor($uid),
        ];

        return redirect()
            ->route('settings.index', ['tab' => 'mis'])
            ->with('mis_test_result', $result)
            ->withInput(['mis_test_uid' => $uid]);
    }
}
