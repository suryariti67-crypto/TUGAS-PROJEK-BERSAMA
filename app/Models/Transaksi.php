<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaksi extends Model
{
    // Nama tabel di database disesuaikan karena tidak pakai bentuk jamak bawaan "transaksis"
    protected $table = 'transaksis';

    // INPUT: Daftar kolom yang diizinkan untuk diisi massal (mass assignment) saat create/update
    protected $fillable = [
        'user_id',
        'tanggal',
        'jenis',
        'kategori',
        'nominal',
        'keterangan',
    ];

    public function user(): BelongsTo
    {
        // OUTPUT: Mengambil data pemilik transaksi (relasi many-to-one ke model User lewat user_id)
        return $this->belongsTo(User::class);
    }
}