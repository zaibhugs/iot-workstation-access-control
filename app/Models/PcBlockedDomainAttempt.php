<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PcBlockedDomainAttempt extends Model
{
    protected $table = 'pc_blocked_domain_attempts';

    protected $fillable = [
        'session_id',
        'rfid_uid',
        'domain',
        'browser',
        'action',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function accessLog()
    {
        return $this->hasOne(PcAccessLogs::class, 'session_id', 'session_id')
            ->where('event_type', 'time_in');
    }
}
