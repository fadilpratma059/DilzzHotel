<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $jumlahBookingTerkonfirmasi = DB::table('booking')
                ->select('kamar_id')
                ->selectRaw('COUNT(*) as jumlah')
                ->where('status', 'dikonfirmasi')
                ->groupBy('kamar_id')
                ->pluck('jumlah', 'kamar_id');

            foreach (DB::table('kamar')->orderBy('id')->get(['id', 'hotel_id', 'jumlah_kamar']) as $kamar) {
                $jumlahTerkonfirmasi = (int) ($jumlahBookingTerkonfirmasi[$kamar->id] ?? 0);

                if ($jumlahTerkonfirmasi === 0) {
                    continue;
                }

                $jumlahKamar = $kamar->jumlah_kamar + $jumlahTerkonfirmasi;
                DB::table('kamar')->where('id', $kamar->id)->increment('jumlah_kamar', $jumlahTerkonfirmasi);

                $jumlahUnit = DB::table('unit_kamar')->where('kamar_id', $kamar->id)->count();

                if ($jumlahUnit >= $jumlahKamar) {
                    continue;
                }

                $nomorTerpakai = array_fill_keys(
                    DB::table('unit_kamar')->where('hotel_id', $kamar->hotel_id)->pluck('nomor_kamar')->all(),
                    true,
                );
                $nomorKamar = 1001;

                foreach (array_keys($nomorTerpakai) as $nomorTerdaftar) {
                    if (ctype_digit((string) $nomorTerdaftar)) {
                        $nomorKamar = max($nomorKamar, (int) $nomorTerdaftar + 1);
                    }
                }

                while ($jumlahUnit < $jumlahKamar) {
                    $nomor = (string) $nomorKamar;

                    if (! isset($nomorTerpakai[$nomor])) {
                        DB::table('unit_kamar')->insert([
                            'hotel_id' => $kamar->hotel_id,
                            'kamar_id' => $kamar->id,
                            'nomor_kamar' => $nomor,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $nomorTerpakai[$nomor] = true;
                        $jumlahUnit++;
                    }

                    $nomorKamar++;
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('Kapasitas kamar hasil migrasi ini tidak dapat dikembalikan dengan aman; gunakan migrasi perbaikan baru.');
    }
};
