<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedStudent extends Model
{
    public const DEFAULT_PERMANENT_REASON = 'Your account has been permanently blocked from using workstations.';

    public const DEFAULT_TEMPORARY_REASON = 'Your account is temporarily blocked from using workstations.';

    public const DEFAULT_REASON = self::DEFAULT_PERMANENT_REASON;

    protected $fillable = [
        'student_number',
        'rfid_uid',
        'student_name',
        'reason',
        'is_active',
        'expires_at',
        'blocked_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    /**
     * Scope to active, non-expired block rules.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function isTemporary(): bool
    {
        return $this->expires_at !== null;
    }

    public function effectiveReason(): string
    {
        $reason = trim((string) $this->reason);

        if ($reason !== '') {
            return $reason;
        }

        return $this->isTemporary()
            ? self::DEFAULT_TEMPORARY_REASON
            : self::DEFAULT_PERMANENT_REASON;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isCurrentlyBlocked(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    /**
     * Find an active block matching either the student number or RFID UID.
     */
    public static function findActiveMatch(?string $studentNumber, ?string $rfidUid): ?self
    {
        $studentNumber = trim((string) $studentNumber);
        $rfidUid = strtoupper(trim((string) $rfidUid));

        if ($studentNumber === '' && $rfidUid === '') {
            return null;
        }

        return self::query()
            ->active()
            ->where(function (Builder $query) use ($studentNumber, $rfidUid): void {
                if ($studentNumber !== '') {
                    $query->orWhere('student_number', $studentNumber);
                }
                if ($rfidUid !== '') {
                    $query->orWhere('rfid_uid', $rfidUid);
                }
            })
            ->latest('id')
            ->first();
    }

    /**
     * Payload shape consumed by workstation desktop clients.
     *
     * @return array<string, mixed>
     */
    public function toClientArray(): array
    {
        return [
            'id' => $this->id,
            'block_type' => $this->isTemporary() ? 'temporary' : 'permanent',
            'student_number' => $this->student_number,
            'rfid_uid' => $this->rfid_uid,
            'student_name' => $this->student_name,
            'reason' => $this->effectiveReason(),
            'expires_at' => $this->expires_at?->toIso8601String(),
        ];
    }
}
