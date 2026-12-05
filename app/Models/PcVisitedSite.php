<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PcVisitedSite extends Model
{
    protected $table = 'pc_visited_sites';

    protected $fillable = [
        'session_id',
        'rfid_uid',
        'domain',
        'browser',
        'seconds',
        'occurred_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
    ];

    public function accessLog()
    {
        return $this->belongsTo(PcAccessLogs::class, 'session_id', 'session_id');
    }
}
