<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // INPUT: Kolom yang boleh diisi saat buat atau perbarui data user
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    // Kolom sensitif yang disembunyikan saat data user diubah ke array/JSON
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        // OUTPUT: Mengatur tipe data otomatis (email_verified_at jadi tanggal/waktu, password otomatis di-hash)
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}