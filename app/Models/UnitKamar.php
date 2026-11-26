<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitKamar extends Model
{
    protected $table = 'unit_kamar';

    protected $fillable = [
        'hotel_id',
        'kamar_id',
        'nomor_kamar',
    ];

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id');
    }

    public function booking(): HasMany
    {
        return $this->hasMany(Booking::class, 'unit_kamar_id');
    }
}
