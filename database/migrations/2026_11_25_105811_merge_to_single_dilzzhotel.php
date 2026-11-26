<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $hotelUtama = DB::table('hotel')
                ->whereRaw('LOWER(nama_hotel) = ?', ['ramayana'])
                ->orderBy('id')
                ->first()
                ?? DB::table('hotel')->orderBy('id')->first();

            if (! $hotelUtama) {
                return;
            }

            $hotelLamaId = DB::table('hotel')
                ->where('id', '!=', $hotelUtama->id)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $favoritDipindah = DB::table('hotel_user')
                ->whereIn('hotel_id', $hotelLamaId)
                ->orderBy('user_id')
                ->get(['user_id', 'created_at', 'updated_at']);

            foreach ($favoritDipindah as $favorit) {
                $sudahFavorit = DB::table('hotel_user')
                    ->where('hotel_id', $hotelUtama->id)
                    ->where('user_id', $favorit->user_id)
                    ->exists();

                if (! $sudahFavorit) {
                    DB::table('hotel_user')->insert([
                        'hotel_id' => $hotelUtama->id,
                        'user_id' => $favorit->user_id,
                        'created_at' => $favorit->created_at,
                        'updated_at' => $favorit->updated_at,
                    ]);
                }
            }

            $nomorTerpakai = array_fill_keys(
                DB::table('unit_kamar')
                    ->where('hotel_id', $hotelUtama->id)
                    ->pluck('nomor_kamar')
                    ->all(),
                true,
            );
            $nomorKamarBerikutnya = 1001;

            foreach (array_keys($nomorTerpakai) as $nomorTerdaftar) {
                if (ctype_digit((string) $nomorTerdaftar)) {
                    $nomorKamarBerikutnya = max($nomorKamarBerikutnya, (int) $nomorTerdaftar + 1);
                }
            }

            $unitKamarDipindah = DB::table('unit_kamar')
                ->whereIn('hotel_id', $hotelLamaId)
                ->orderBy('id')
                ->get(['id']);

            foreach ($unitKamarDipindah as $unitKamar) {
                while (isset($nomorTerpakai[(string) $nomorKamarBerikutnya])) {
                    $nomorKamarBerikutnya++;
                }

                $nomorKamar = (string) $nomorKamarBerikutnya;

                DB::table('unit_kamar')
                    ->where('id', $unitKamar->id)
                    ->update([
                        'hotel_id' => $hotelUtama->id,
                        'nomor_kamar' => $nomorKamar,
                    ]);

                $nomorTerpakai[$nomorKamar] = true;
                $nomorKamarBerikutnya++;
            }

            DB::table('kamar')
                ->whereIn('hotel_id', $hotelLamaId)
                ->update(['hotel_id' => $hotelUtama->id]);

            DB::table('hotel')
                ->where('id', $hotelUtama->id)
                ->update([
                    'nama_hotel' => 'DilzzHotel',
                    'updated_at' => now(),
                ]);

            DB::table('hotel_user')->whereIn('hotel_id', $hotelLamaId)->delete();
            DB::table('hotel')->whereIn('id', $hotelLamaId)->delete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Penggabungan data hotel tidak dapat dibatalkan dengan aman.');
    }
};
