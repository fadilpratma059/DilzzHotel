<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('hotel', function (Blueprint $table): void {
            $table->string('nomor_whatsapp', 30)->nullable();
        });

        Schema::create('unit_kamar', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotel')->cascadeOnDelete();
            $table->foreignId('kamar_id')->constrained('kamar')->cascadeOnDelete();
            $table->string('nomor_kamar', 30);
            $table->timestamps();
            $table->unique(['hotel_id', 'nomor_kamar']);
        });

        Schema::table('booking', function (Blueprint $table): void {
            $table->foreignId('unit_kamar_id')
                ->nullable()
                ->after('kamar_id')
                ->constrained('unit_kamar')
                ->nullOnDelete();
        });

        DB::table('hotel')
            ->whereRaw('LOWER(nama_hotel) = ?', ['ramayana'])
            ->whereNull('nomor_whatsapp')
            ->update(['nomor_whatsapp' => '089531351199']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking', function (Blueprint $table): void {
            $table->dropForeign(['unit_kamar_id']);
            $table->dropColumn('unit_kamar_id');
        });

        Schema::dropIfExists('unit_kamar');

        Schema::table('hotel', function (Blueprint $table): void {
            $table->dropColumn('nomor_whatsapp');
        });
    }
};
