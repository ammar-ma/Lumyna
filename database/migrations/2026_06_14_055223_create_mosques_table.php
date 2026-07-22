<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mosques', function (Blueprint $table) {
            $table->id(); // id INT AUTO_INCREMENT PRIMARY KEY
            $table->string('name', 45);
            $table->text('address'); // Memperbaiki typo 'adress' menjadi 'address'
            $table->string('region', 45);
            $table->string('phone', 45);
            $table->string('email', 45);
            $table->string('pic_name', 45);
            $table->tinyInteger('is_active')->default(1); // 1 = active, 0 = inactive
            $table->timestamps(); // Menambahkan created_at dan updated_at secara otomatis
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mosques');
    }
};