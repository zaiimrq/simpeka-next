<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_templates', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('name'); // contoh: Jadwal Penerbangan Wamena
            $table->string('slug')->unique(); // contoh: jadwal-penerbangan-wamena
            $table->string('category', 50)->index(); // pesawat, kapal, kereta, bus, lainnya
            $table->string('section_title')->nullable(); // contoh: BAGIAN 1 - LANGSUNG DARI WAMENA...
            $table->text('description')->nullable();
            $table->json('columns'); // definisi kolom dinamis [{key, label, type}]
            $table->string('primary_display_key', 100)->nullable(); // kolom utama utk label dropdown
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_templates');
    }
};
