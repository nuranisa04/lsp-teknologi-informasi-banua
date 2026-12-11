<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InteractionHistory extends Model
{
    protected $table = 'riwayat_interaksi';

    protected $primaryKey = 'id_interaksi';

    protected $guarded = [];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(ContactActivity::class, 'id_aktivitas', 'id_aktivitas');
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'id_interaksi', 'id_interaksi');
    }
}
