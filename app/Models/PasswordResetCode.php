<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasswordResetCode extends Model
{
    protected $table = 'password_reset_codes';

    protected $fillable = [
        'email',
        'code',
        'attempts',
        'expires_at',
        'verified_at',
        'reset_token',
    ];

    protected $hidden = [
        'code',
        'reset_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Memeriksa apakah kode verifikasi sudah melewati batas waktu berlaku.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
