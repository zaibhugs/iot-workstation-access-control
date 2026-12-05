<?php

namespace App\Http\Controllers;

use App\Models\BlockedStudent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BlockedStudentController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $blockType = $request->input('block_type') === 'temporary' ? 'temporary' : 'permanent';

        $rules = [
            'block_type' => ['nullable', 'in:permanent,temporary'],
            'student_number' => ['nullable', 'string', 'max:100', 'required_without:rfid_uid'],
            'rfid_uid' => ['nullable', 'string', 'max:100', 'required_without:student_number'],
            'student_name' => ['nullable', 'string', 'max:150'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];

        if ($blockType === 'temporary') {
            $rules['expires_at'] = ['required', 'date', 'after:now'];
        }

        $validated = $request->validate($rules, [
            'student_number.required_without' => 'Enter a Student Number or an RFID Card UID.',
            'rfid_uid.required_without' => 'Enter an RFID Card UID or a Student Number.',
            'expires_at.required' => 'Please select an expiration date and time for a temporary block.',
        ]);

        $studentNumber = trim((string) ($validated['student_number'] ?? ''));
        $rfidUid = strtoupper(trim((string) ($validated['rfid_uid'] ?? '')));

        BlockedStudent::create([
            'student_number' => $studentNumber !== '' ? $studentNumber : null,
            'rfid_uid' => $rfidUid !== '' ? $rfidUid : null,
            'student_name' => trim((string) ($validated['student_name'] ?? '')) ?: null,
            'reason' => trim((string) ($validated['reason'] ?? '')) ?: null,
            'is_active' => true,
            'expires_at' => $blockType === 'temporary' ? ($validated['expires_at'] ?? null) : null,
            'blocked_by' => $request->user()?->id,
        ]);

        return $this->back($request, 'Blocked student added.', $blockType);
    }

    public function update(Request $request, BlockedStudent $blockedStudent): RedirectResponse
    {
        if ($request->boolean('toggle_only')) {
            $blockedStudent->update([
                'is_active' => ! $blockedStudent->is_active,
            ]);

            $status = $blockedStudent->is_active ? 're-activated' : 'unblocked';

            return $this->back($request, "Student block {$status}.");
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $blockedStudent->update([
            'reason' => trim((string) ($validated['reason'] ?? '')) ?: null,
            'expires_at' => $validated['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return $this->back($request, 'Blocked student updated.');
    }

    public function destroy(Request $request, BlockedStudent $blockedStudent): RedirectResponse
    {
        $blockedStudent->delete();

        return $this->back($request, 'Blocked student removed.');
    }

    private function back(Request $request, string $message, ?string $subtab = null): RedirectResponse
    {
        $resolvedSubtab = $subtab ?? $request->input('block_subtab');
        if (! in_array($resolvedSubtab, ['permanent', 'temporary'], true)) {
            $resolvedSubtab = 'permanent';
        }

        $query = array_filter([
            'tab' => 'blocked-students',
            'block_subtab' => $resolvedSubtab,
            'blocked_page' => $request->input('blocked_page'),
            'blocked_search' => $request->input('blocked_search'),
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()
            ->route('settings.index', $query)
            ->withFragment('blocked-students')
            ->with('active_tab', 'blocked-students')
            ->with('block_subtab', $resolvedSubtab)
            ->with('success', $message);
    }
}
