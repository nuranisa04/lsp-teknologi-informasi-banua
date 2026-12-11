<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappLog extends Model
{
    protected $table = 'whatsapp_log';

    protected $primaryKey = 'id_whatsapp_log';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['waktu_pengiriman' => 'datetime'];
    }

    public function interaction(): BelongsTo
    {
        return $this->belongsTo(InteractionHistory::class, 'id_interaksi', 'id_interaksi');
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'id_mitra', 'id_mitra');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(PicMitra::class, 'id_pic', 'id_pic');
    }
}
