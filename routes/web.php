<?php

use App\Models\Barcode;
use App\Models\Template;
use App\Services\CustomTemplateService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::redirect('/', '/dashboard');

Route::middleware(['auth'])->group(function () {
    Route::get('/templates/{template}/pdf', function (Template $template) {
        abort_unless(
            filled($template->file_path) &&
                Storage::disk('public')->exists($template->file_path),
            404,
        );

        return response()->file(
            Storage::disk('public')->path($template->file_path),
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'no-store',
            ],
        );
    })->name('templates.pdf');

    Route::get('/barcodes/{barcode}/image', function (Barcode $barcode) {
        abort_unless(
            filled($barcode->image_path) &&
                Storage::disk('public')->exists($barcode->image_path),
            404,
        );

        return response()->file(
            Storage::disk('public')->path($barcode->image_path),
            [
                'Cache-Control' => 'no-store',
            ],
        );
    })->name('barcodes.image');

    Route::get('/custom-template-images/{filename}', function (
        string $filename,
    ) {
        $safeFilename = basename($filename);
        $path = CustomTemplateService::IMAGE_DIR.'/'.$safeFilename;

        abort_unless(Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'no-store',
        ]);
    })
        ->where('filename', '[A-Za-z0-9._-]+')
        ->name('custom-templates.image');
});
