<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fasilitas', function (Blueprint $table) {
            // Masjid pemilik fasilitas ini.
            // Nullable dulu supaya migration aman jalan di tabel yang sudah ada isinya;
            // isi data lama lewat query manual, lalu (opsional) ubah ke NOT NULL di migration terpisah.
            $table->foreignId('mosque_id')
                ->nullable()
                ->after('id')
                ->constrained('mosques')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fasilitas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mosque_id');
        });
    }
};