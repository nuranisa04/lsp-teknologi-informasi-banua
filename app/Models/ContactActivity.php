<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactActivity extends Model
{
    protected $table = 'aktivitas_kontak';

    protected $primaryKey = 'id_aktivitas';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_kontak' => 'date'];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(PicMitra::class, 'id_pic', 'id_pic');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(InteractionHistory::class, 'id_aktivitas', 'id_aktivitas');
    }
}
