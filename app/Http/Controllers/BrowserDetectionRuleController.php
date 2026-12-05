<?php

namespace App\Http\Controllers;

use App\Http\Requests\BrowserDetectionRuleRequest;
use App\Models\BrowserDetectionRule;
use Illuminate\Support\Facades\DB;

class BrowserDetectionRuleController extends Controller
{
    public function store(BrowserDetectionRuleRequest $request)
    {
        BrowserDetectionRule::create($this->payload($request));

        return $this->back('Browser detection rule added.');
    }

    public function update(BrowserDetectionRuleRequest $request, BrowserDetectionRule $rule)
    {
        $rule->update($this->payload($request));

        return $this->back('Browser detection rule updated.');
    }

    public function destroy(BrowserDetectionRule $rule)
    {
        $rule->delete();

        return $this->back('Browser detection rule removed.');
    }

    public function reset()
    {
        DB::transaction(function (): void {
            BrowserDetectionRule::query()->delete();

            foreach (BrowserDetectionRule::defaults() as $rule) {
                BrowserDetectionRule::create($rule);
            }
        });

        return $this->back('Browser detection rules reset to defaults.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(BrowserDetectionRuleRequest $request): array
    {
        $validated = $request->validated();

        return [
            'display_name' => trim($validated['display_name']),
            'family' => $validated['family'],
            'process_names' => implode(', ', $request->normalizedProcessNames()),
            'is_enabled' => $request->boolean('is_enabled'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    private function back(string $message)
    {
        return redirect()
            ->route('settings.index', ['tab' => 'browser'])
            ->with('success', $message);
    }
}
