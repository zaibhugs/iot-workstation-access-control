<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlockedDomainRequest;
use App\Models\BlockedDomain;
use Illuminate\Validation\ValidationException;

class BlockedDomainController extends Controller
{
    public function store(BlockedDomainRequest $request)
    {
        $domain = $request->normalizedDomain();

        $this->ensureUnique($domain);

        BlockedDomain::create([
            'domain' => $domain,
            'note' => $this->note($request),
            'is_enabled' => $request->boolean('is_enabled'),
        ]);

        return $this->back('Blocked domain added.');
    }

    public function update(BlockedDomainRequest $request, BlockedDomain $blockedDomain)
    {
        $domain = $request->normalizedDomain();

        $this->ensureUnique($domain, $blockedDomain->id);

        $blockedDomain->update([
            'domain' => $domain,
            'note' => $this->note($request),
            'is_enabled' => $request->boolean('is_enabled'),
        ]);

        return $this->back('Blocked domain updated.');
    }

    public function destroy(BlockedDomain $blockedDomain)
    {
        $blockedDomain->delete();

        return $this->back('Blocked domain removed.');
    }

    private function ensureUnique(?string $domain, ?int $ignoreId = null): void
    {
        if ($domain === null) {
            return;
        }

        $query = BlockedDomain::query()->where('domain', $domain);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'domain' => 'This domain is already in the blocked list.',
            ]);
        }
    }

    private function note(BlockedDomainRequest $request): ?string
    {
        $note = trim((string) $request->validated('note', ''));

        return $note === '' ? null : $note;
    }

    private function back(string $message)
    {
        return redirect()
            ->route('settings.index', ['tab' => 'blocked'])
            ->with('success', $message);
    }
}
