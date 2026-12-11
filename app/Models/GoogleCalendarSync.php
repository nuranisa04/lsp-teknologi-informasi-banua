<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleCalendarSync extends Model
{
    protected $table = 'google_calendar';

    protected $primaryKey = 'id_sinkronisasi';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['waktu_sinkronisasi' => 'datetime'];
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class, 'id_meeting', 'id_meeting');
    }
}
