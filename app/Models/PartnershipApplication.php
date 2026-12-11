<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PartnershipApplication extends Model
{
    protected $table = 'pengajuan_kerja_sama';

    protected $primaryKey = 'id_pengajuan';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal_pengajuan' => 'datetime',
            'tanggal_keputusan' => 'datetime',
        ];
    }

    public function mou(): HasOne
    {
        return $this->hasOne(MemorandumOfUnderstanding::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'id_jurusan_mitra', 'id_jurusan_mitra');
    }
}
