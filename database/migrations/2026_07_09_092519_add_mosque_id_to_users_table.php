<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Masjid tempat user ini bertugas.
            // Nullable karena admin-sistem tidak terikat ke masjid tertentu.
            $table->foreignId('mosque_id')
                ->nullable()
                ->after('role')
                ->constrained('mosques')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mosque_id');
        });
    }
};