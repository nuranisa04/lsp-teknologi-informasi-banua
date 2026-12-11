<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    protected $fillable = [
        'id_role',
        'nama',
        'foto_profile',
        'email',
        'password',
        'no_whatsapp',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'password_set_at' => 'datetime',
        ];
    }

    /**
     * Memeriksa apakah pengguna sudah mengatur password akun aplikasi.
     */
    public function hasAppPassword(): bool
    {
        return $this->password_set_at !== null;
    }

    /**
     * Relasi dengan tabel roles.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(
            Role::class,
            'id_role',
            'id_role'
        );
    }

    /**
     * Relasi dengan data mitra.
     */
    public function mitras(): HasMany
    {
        return $this->hasMany(
            Mitra::class,
            'id_user',
            'id_user'
        );
    }

    /**
     * Relasi dengan akun Google.
     */
    public function googleAccount(): HasOne
    {
        return $this->hasOne(
            GoogleAccount::class,
            'id_user',
            'id_user'
        );
    }

    public function googleCalendarAccount(): HasOne
    {
        return $this->hasOne(
            GoogleCalendarAccount::class,
            'id_user',
            'id_user'
        );
    }

    /**
     * Memeriksa apakah pengguna merupakan Admin.
     */
    public function isAdmin(): bool
    {
        return $this->role?->nama_role === 'Admin LSP';
    }

    /**
     * Memeriksa apakah pengguna merupakan Pimpinan.
     */
    public function isPimpinan(): bool
    {
        return $this->role?->nama_role === 'Pimpinan';
    }
}
