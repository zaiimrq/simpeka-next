<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_template_fields', function (Blueprint $table) {
            $table->id();
            $table
                ->foreignId('custom_template_id')
                ->constrained('custom_templates')
                ->cascadeOnDelete();
            $table
                ->foreignId('barcode_id')
                ->nullable()
                ->constrained('barcodes')
                ->nullOnDelete();
            $table->string('field_name'); // nama asli AcroForm di PDF
            $table->string('matched_column_key', 100)->nullable(); // key kolom DataTemplate yang cocok
            $table->string('value_source', 20)->default('manual'); // auto | manual
            $table->string('native_kind', 40)->default('PDFTextField'); // PDFTextField | PDFButton
            $table->string('mode', 20)->default('text'); // text | image
            $table->boolean('is_multiline')->default(false);
            $table->text('default_text')->nullable();
            $table->longText('text_value')->nullable();
            $table->string('image_source_type', 20)->nullable(); // upload | barcode
            $table->string('uploaded_image_path')->nullable();
            $table->string('image_original_name')->nullable();
            $table->unsignedSmallInteger('page_number')->default(1);
            $table->json('widget_positions')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['custom_template_id', 'field_name']);
            $table->index(['custom_template_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_template_fields');
    }
};
