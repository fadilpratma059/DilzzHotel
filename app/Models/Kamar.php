<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kamar extends Model
{
    protected $table = 'kamar';

    protected $fillable = [
        'hotel_id',
        'nama_kamar',
        'tipe_kamar',
        'harga_per_malam',
        'jumlah_kamar',
        'fasilitas',
        'gambar',
    ];

    public function gambarUrl(): string
    {
        $namaFile = $this->gambar;

        if (is_string($namaFile) && $namaFile !== '' && basename($namaFile) === $namaFile && is_file(public_path('images/kamar/'.$namaFile))) {
            return asset('images/kamar/'.$namaFile);
        }

        return asset('images/kamar/default.svg');
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function booking(): HasMany
    {
        return $this->hasMany(Booking::class, 'kamar_id');
    }

    public function unitKamar(): HasMany
    {
        return $this->hasMany(UnitKamar::class, 'kamar_id');
    }
}
