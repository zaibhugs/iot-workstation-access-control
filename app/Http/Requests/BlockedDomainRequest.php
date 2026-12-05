<?php

namespace App\Http\Requests;

use App\Models\BlockedDomain;
use Illuminate\Foundation\Http\FormRequest;

class BlockedDomainRequest extends FormRequest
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
            'domain' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'is_enabled' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $domain = $this->normalizedDomain();

            if ($domain === null) {
                $validator->errors()->add(
                    'domain',
                    'Enter a valid domain (for example, youtube.com). Do not include paths or queries.'
                );
            }
        });
    }

    public function normalizedDomain(): ?string
    {
        return BlockedDomain::normalizeDomain((string) $this->input('domain'));
    }
}
