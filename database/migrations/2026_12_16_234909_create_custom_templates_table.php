<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_templates', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('template_id')
                ->constrained('templates')
                ->restrictOnDelete();
            $table
                ->foreignId('data_template_id')
                ->nullable()
                ->constrained('data_templates')
                ->nullOnDelete();
            $table
                ->foreignId('data_template_row_id')
                ->nullable()
                ->constrained('data_template_rows')
                ->nullOnDelete();
            $table
                ->foreignId('user_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('title');
            $table->string('status', 30)->default('draft')->index(); // draft, final
            $table->boolean('flatten_pdf')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_templates');
    }
};
