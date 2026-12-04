<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            // Keterangan singkat untuk kartu menu pelanggan (isi paket / jumlah orang).
            $table->string('deskripsi', 160)->nullable()->after('harga_satuan');
        });
    }

    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropColumn('deskripsi');
        });
    }
};
