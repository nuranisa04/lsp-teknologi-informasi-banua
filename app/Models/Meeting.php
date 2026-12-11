<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meeting extends Model
{
    protected $table = 'jadwal_meeting';

    protected $primaryKey = 'id_meeting';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_meeting' => 'date'];
    }

    public function synchronizations(): HasMany
    {
        return $this->hasMany(GoogleCalendarSync::class, 'id_meeting', 'id_meeting');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'id_jurusan_mitra', 'id_jurusan_mitra');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(PicMitra::class, 'id_pic', 'id_pic');
    }
}
