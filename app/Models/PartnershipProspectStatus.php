<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnershipProspectStatus extends Model
{
    protected $table = 'status_kerja_sama_calon_mitra';

    protected $primaryKey = 'id_status';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tanggal_status' => 'datetime'];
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
