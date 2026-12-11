<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemorandumOfUnderstanding extends Model
{
    protected $table = 'data_mou';

    protected $primaryKey = 'id_mou';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_berakhir' => 'date',
        ];
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(PartnershipApplication::class, 'id_pengajuan', 'id_pengajuan');
    }
}
