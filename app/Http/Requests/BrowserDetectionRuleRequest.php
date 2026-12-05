<?php

namespace App\Http\Requests;

use App\Models\BrowserDetectionRule;
use Illuminate\Foundation\Http\FormRequest;

class BrowserDetectionRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:50'],
            'family' => ['required', 'string', 'in:'.implode(',', BrowserDetectionRule::FAMILIES)],
            'process_names' => ['required', 'string', 'max:1000'],
            'is_enabled' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }

    /**
     * Validate the individual process names, not just the raw string.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $tokens = $this->rawProcessNameTokens();

            if ($tokens === []) {
                $validator->errors()->add(
                    'process_names',
                    'Add at least one process name.'
                );

                return;
            }

            if (count($tokens) > 20) {
                $validator->errors()->add(
                    'process_names',
                    'A rule can list at most 20 process names.'
                );
            }

            foreach ($tokens as $token) {
                if (BrowserDetectionRule::normalizeProcessName($token) === null) {
                    $validator->errors()->add(
                        'process_names',
                        "Invalid process name \"{$token}\". Use letters, numbers, dot, dash, or underscore."
                    );
                }
            }
        });
    }

    /**
     * Normalized, de-duplicated process names for storage.
     *
     * @return array<int, string>
     */
    public function normalizedProcessNames(): array
    {
        $names = [];

        foreach ($this->rawProcessNameTokens() as $token) {
            $name = BrowserDetectionRule::normalizeProcessName($token);

            if ($name !== null && ! in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @return array<int, string>
     */
    private function rawProcessNameTokens(): array
    {
        $parts = preg_split('/[,\r\n]+/', (string) $this->input('process_names')) ?: [];

        return array_values(array_filter(
            array_map('trim', $parts),
            fn (string $value): bool => $value !== ''
        ));
    }
}
