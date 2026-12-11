<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurusan extends Model
{
    protected $table = 'jurusan_mitra';

    protected $primaryKey = 'id_jurusan_mitra';

    protected $fillable = ['id_mitra', 'nama_jurusan', 'no_telepon', 'email', 'jenis_email', 'status'];

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    public function pics(): BelongsToMany
    {
        return $this->belongsToMany(PicMitra::class, 'jurusan_pic', 'id_jurusan_mitra', 'id_pic')
            ->withPivot('id_jurusan_pic')
            ->withTimestamps();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(PartnershipApplication::class, 'id_jurusan_mitra', 'id_jurusan_mitra');
    }
}
