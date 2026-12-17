<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_template_rows', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('data_template_id')
                ->constrained('data_templates')
                ->cascadeOnDelete();
            $table->string('row_label'); // contoh: IW-1634 | Wings Air | Wamena - Jayapura (07:30)
            $table->string('lookup_key', 100)->nullable()->index(); // contoh: IW-1634 (pencarian cepat)
            $table->json('data'); // key-value dinamis sesuai columns induk
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['data_template_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_template_rows');
    }
};
