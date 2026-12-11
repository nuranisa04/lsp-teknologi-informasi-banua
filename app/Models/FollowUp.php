<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
    protected $table = 'follow_up';

    protected $primaryKey = 'id_follow_up';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_follow_up' => 'datetime'];
    }

    public function interaction(): BelongsTo
    {
        return $this->belongsTo(InteractionHistory::class, 'id_interaksi', 'id_interaksi');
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
