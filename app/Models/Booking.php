<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    protected $table = 'booking';

    protected $fillable = [
        'user_id',
        'kamar_id',
        'unit_kamar_id',
        'check_in',
        'check_out',
        'total_malam',
        'total_harga',
        'status',
        'catatan_admin',
    ];

    public static function checkoutExpired(): void
    {
        self::query()
            ->where('status', 'dikonfirmasi')
            ->whereDate('check_out', '<=', Carbon::today('Asia/Jakarta')->toDateString())
            ->orderBy('id')
            ->chunkById(100, function (Collection $daftarBooking): void {
                foreach ($daftarBooking as $booking) {
                    $booking->completeCheckout();
                }
            });
    }

    public function completeCheckout(): bool
    {
        return DB::transaction(function (): bool {
            $booking = self::query()->lockForUpdate()->findOrFail($this->getKey());

            if ($booking->status !== 'dikonfirmasi') {
                return false;
            }

            Kamar::query()->lockForUpdate()->findOrFail($booking->kamar_id);
            $booking->update(['status' => 'checkout']);

            return true;
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id');
    }

    public function unitKamar(): BelongsTo
    {
        return $this->belongsTo(UnitKamar::class, 'unit_kamar_id');
    }
}
