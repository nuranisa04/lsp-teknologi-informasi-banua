<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmNotification extends Model
{
    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status_baca' => 'boolean',
            'tanggal_notifikasi' => 'datetime',
        ];
    }
}
