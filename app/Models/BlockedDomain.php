<?php

namespace App\Models;

use App\Services\DomainNormalizer;
use Illuminate\Database\Eloquent\Model;

class BlockedDomain extends Model
{
    protected $fillable = [
        'domain',
        'is_enabled',
        'note',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
    ];

    /**
     * Normalize a domain for storage and comparison.
     */
    public static function normalizeDomain(string $value): ?string
    {
        return DomainNormalizer::normalize($value);
    }

    /**
     * Minimal payload for the workstation client config.
     *
     * @return array<string, mixed>
     */
    public function toClientArray(): array
    {
        return [
            'domain' => $this->domain,
            'is_enabled' => (bool) $this->is_enabled,
        ];
    }
}
