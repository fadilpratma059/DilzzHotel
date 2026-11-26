<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hotel extends Model
{
    protected $table = 'hotel';

    protected $fillable = [
        'nama_hotel',
        'kota',
        'alamat',
        'deskripsi',
        'gambar',
        'nomor_whatsapp',
        'instagram_url',
    ];

    public function gambarUrl(): string
    {
        $namaFile = $this->gambar;

        if (is_string($namaFile) && $namaFile !== '' && basename($namaFile) === $namaFile && is_file(public_path('images/hotel/'.$namaFile))) {
            return asset('images/hotel/'.$namaFile);
        }

        return asset('images/hotel/default.svg');
    }

    public function kamar(): HasMany
    {
        return $this->hasMany(Kamar::class, 'hotel_id');
    }
}
