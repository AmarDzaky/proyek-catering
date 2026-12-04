<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Bawaan 'pelanggan': akun baru (registrasi) tidak pernah otomatis admin.
            $table->string('role', 20)->default('pelanggan')->after('password')->index();
            $table->string('no_hp', 15)->nullable()->after('role');
            $table->text('alamat')->nullable()->after('no_hp');
        });

        // Sebelum ada registrasi, semua akun yang ada adalah admin.
        DB::table('users')->update(['role' => 'admin']);

        Schema::table('pesanan', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pesanan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'no_hp', 'alamat']);
        });
    }
};
