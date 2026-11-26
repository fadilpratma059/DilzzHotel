<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $hotelId = DB::table('hotel')
                ->where('nama_hotel', 'DilzzHotel')
                ->orderBy('id')
                ->value('id');

            if (! $hotelId) {
                return;
            }

            DB::table('hotel')
                ->where('id', $hotelId)
                ->where('gambar', '20261125014408_6b063d68676ca.png')
                ->update([
                    'gambar' => '20261125055056_6b06774075f16.jpg',
                    'updated_at' => now(),
                ]);

            DB::table('kamar')
                ->where('hotel_id', $hotelId)
                ->where('gambar', '20261125060620_6b067adcae9a9.jpg')
                ->update([
                    'gambar' => null,
                    'updated_at' => now(),
                ]);
        });
    }

    public function down(): void
    {
        throw new LogicException('Perubahan foto hotel dan kamar tidak dapat dibatalkan dengan aman.');
    }
};
