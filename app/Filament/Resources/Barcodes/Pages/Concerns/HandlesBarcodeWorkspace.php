<?php

namespace App\Filament\Resources\Barcodes\Pages\Concerns;

use App\Filament\Resources\Barcodes\BarcodeResource;
use App\Models\Barcode;
use App\Services\CustomTemplateService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

trait HandlesBarcodeWorkspace
{
    /**
     * Payload konfigurasi awal untuk Alpine.js di halaman Create dan Edit.
     *
     * @return array<string, mixed>
     */
    public function buildBarcodeWorkspaceConfig(?Barcode $record = null): array
    {
        $hasImage =
            $record &&
            filled($record->image_path) &&
            Storage::disk('public')->exists($record->image_path);

        return [
            'isEditMode' => $record !== null,
            'listUrl' => BarcodeResource::getUrl('index'),
            'symbologies' => BarcodeResource::SYMBOLOGIES,
            'initialState' => [
                'name' => (string) ($record?->name ?? ''),
                'symbology' => (string) ($record?->symbology ?? 'pdf417'),
                'content' => (string) ($record?->content ?? ''),
                'saved_image_url' => $hasImage
                    ? route('barcodes.image', ['barcode' => $record->id], false)
                    : null,
            ],
        ];
    }

    /**
     * Validasi dan penyimpanan record Barcode beserta file fisik PNG di disk public.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function persistBarcodePayload(
        array $payload,
        ?Barcode $existing = null,
    ): array {
        $validator = Validator::make(
            $payload,
            [
                'name' => ['required', 'string', 'max:255'],
                'symbology' => [
                    'required',
                    'string',
                    Rule::in(array_keys(BarcodeResource::SYMBOLOGIES)),
                ],
                'content' => ['required', 'string', 'max:4000'],
                'image_data_url' => ['nullable', 'string'],
            ],
            [
                'name.required' => 'Nama Barcode wajib diisi.',
                'symbology.required' => 'Pilih jenis simbologi barcode.',
                'symbology.in' => 'Jenis simbologi barcode tidak dikenali.',
                'content.required' => 'Isi atau kode barcode wajib diisi.',
                'content.max' => 'Isi barcode maksimal 4000 karakter.',
            ],
        );

        if ($validator->fails()) {
            return [
                'ok' => false,
                'message' => $validator->errors()->first(),
            ];
        }

        $content = (string) $payload['content'];
        if (trim($content) === '') {
            return [
                'ok' => false,
                'message' => 'Isi atau kode barcode tidak boleh hanya spasi kosong.',
            ];
        }

        $service = app(CustomTemplateService::class);
        $oldImagePath = $existing?->image_path;
        $hasExistingFile =
            filled($oldImagePath) &&
            Storage::disk('public')->exists($oldImagePath);
        $incomingDataUrl = $payload['image_data_url'] ?? null;
        $newImagePath = null;

        if (is_string($incomingDataUrl) && $incomingDataUrl !== '') {
            $newImagePath = $service->storeBase64Image(
                $incomingDataUrl,
                'barcodes',
            );
            if ($newImagePath === null) {
                return [
                    'ok' => false,
                    'message' => 'Gambar barcode PNG tidak valid atau melebihi batas ukuran 5 MB.',
                ];
            }
        } elseif ($existing === null || ! $hasExistingFile) {
            return [
                'ok' => false,
                'message' => 'Pratinjau barcode PNG belum tersedia. Pastikan isi barcode valid lalu muat ulang pratinjau.',
            ];
        }

        try {
            $saved = DB::transaction(function () use (
                $payload,
                $content,
                $existing,
                $newImagePath,
            ): Barcode {
                $barcode = $existing ?? new Barcode;
                $barcode->name = trim((string) $payload['name']);
                $barcode->symbology = (string) $payload['symbology'];
                $barcode->content = $content;

                if ($newImagePath !== null) {
                    $barcode->image_path = $newImagePath;
                }

                if (
                    $existing === null &&
                    Schema::hasColumn($barcode->getTable(), 'user_id')
                ) {
                    $barcode->user_id = auth()->id();
                }

                $barcode->save();

                return $barcode;
            });
        } catch (Throwable $e) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $e;
        }

        // Hapus file PNG lama setelah database berhasil diperbarui
        if (
            $newImagePath !== null &&
            filled($oldImagePath) &&
            $oldImagePath !== $newImagePath
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        if ($existing === null) {
            Notification::make()
                ->title('Barcode berhasil dibuat.')
                ->success()
                ->send();

            $this->redirect(
                BarcodeResource::getUrl('edit', ['record' => $saved]),
                navigate: false,
            );

            return [
                'ok' => true,
                'id' => $saved->id,
            ];
        }

        Notification::make()
            ->title('Perubahan Barcode berhasil disimpan.')
            ->success()
            ->send();

        return [
            'ok' => true,
            'message' => 'Perubahan barcode berhasil disimpan.',
            'image_url' => route(
                'barcodes.image',
                ['barcode' => $saved->id],
                false,
            ),
        ];
    }
}
