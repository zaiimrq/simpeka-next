<?php

namespace App\Services;

use App\Models\Barcode;
use App\Models\CustomTemplate;
use App\Models\CustomTemplateField;
use App\Models\DataTemplate;
use App\Models\DataTemplateRow;
use App\Models\Template;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CustomTemplateService
{
    public const IMAGE_DIR = 'custom-template-images';

    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5 MB

    public function __construct(protected AcroFormMatcherService $matcher) {}

    /**
     * Menyimpan atau memperbarui CustomTemplate beserta seluruh baris CustomTemplateField.
     *
     * @param  array<string, mixed>  $payload
     */
    public function persist(
        array $payload,
        ?CustomTemplate $existing = null,
        ?int $userId = null,
    ): CustomTemplate {
        /** @var array<int, string> $newlyWrittenFiles */
        $newlyWrittenFiles = [];

        try {
            return DB::transaction(function () use (
                $payload,
                $existing,
                $userId,
                &$newlyWrittenFiles,
            ): CustomTemplate {
                $dataTemplateId = filled($payload['data_template_id'] ?? null)
                    ? (int) $payload['data_template_id']
                    : null;

                $dataTemplateRowId = filled(
                    $payload['data_template_row_id'] ?? null,
                )
                    ? (int) $payload['data_template_row_id']
                    : null;

                // Pastikan row benar-benar milik DataTemplate yang dipilih
                if ($dataTemplateRowId !== null) {
                    $row = DataTemplateRow::query()->find($dataTemplateRowId);
                    if (
                        ! $row ||
                        ($dataTemplateId !== null &&
                            $row->data_template_id !== $dataTemplateId)
                    ) {
                        $dataTemplateRowId = null;
                    } elseif ($dataTemplateId === null) {
                        $dataTemplateId = $row->data_template_id;
                    }
                }

                $status = in_array(
                    $payload['status'] ?? null,
                    [
                        CustomTemplate::STATUS_DRAFT,
                        CustomTemplate::STATUS_FINAL,
                    ],
                    true,
                )
                    ? (string) $payload['status']
                    : CustomTemplate::STATUS_DRAFT;

                $attributes = [
                    'template_id' => (int) $payload['template_id'],
                    'data_template_id' => $dataTemplateId,
                    'data_template_row_id' => $dataTemplateRowId,
                    'title' => trim((string) $payload['title']),
                    'status' => $status,
                    'flatten_pdf' => (bool) ($payload['flatten_pdf'] ?? true),
                    'notes' => filled($payload['notes'] ?? null)
                        ? trim((string) $payload['notes'])
                        : null,
                ];

                if ($existing) {
                    $existing->update($attributes);
                    $customTemplate = $existing;
                } else {
                    $attributes['user_id'] = $userId;
                    $customTemplate = CustomTemplate::create($attributes);
                }

                $existingFieldsByName = $customTemplate
                    ->fields()
                    ->get()
                    ->keyBy('field_name');

                $validBarcodeIds = Barcode::query()
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                $rawFields = is_array($payload['fields'] ?? null)
                    ? $payload['fields']
                    : [];
                $keptFieldNames = [];

                foreach (array_values($rawFields) as $index => $field) {
                    if (! is_array($field)) {
                        continue;
                    }

                    $fieldName = trim(
                        (string) ($field['name'] ??
                            ($field['field_name'] ?? '')),
                    );
                    if ($fieldName === '') {
                        continue;
                    }

                    $keptFieldNames[] = $fieldName;

                    /** @var CustomTemplateField|null $current */
                    $current = $existingFieldsByName->get($fieldName);

                    $nativeKind =
                        ($field['nativeKind'] ??
                            ($field['native_kind'] ??
                                CustomTemplateField::NATIVE_TEXT)) ===
                        CustomTemplateField::NATIVE_BUTTON
                            ? CustomTemplateField::NATIVE_BUTTON
                            : CustomTemplateField::NATIVE_TEXT;

                    $mode =
                        ($field['mode'] ?? CustomTemplateField::MODE_TEXT) ===
                        CustomTemplateField::MODE_IMAGE
                            ? CustomTemplateField::MODE_IMAGE
                            : CustomTemplateField::MODE_TEXT;

                    $imageSourceType = null;
                    $barcodeId = null;
                    $uploadedImagePath = $current?->uploaded_image_path;
                    $imageOriginalName = filled(
                        $field['imageFileName'] ??
                            ($field['image_original_name'] ?? null),
                    )
                        ? (string) ($field['imageFileName'] ??
                            $field['image_original_name'])
                        : null;

                    if ($mode === CustomTemplateField::MODE_IMAGE) {
                        $imageSourceType =
                            ($field['imageSourceType'] ??
                                ($field['image_source_type'] ??
                                    CustomTemplateField::IMAGE_SOURCE_UPLOAD)) ===
                            CustomTemplateField::IMAGE_SOURCE_BARCODE
                                ? CustomTemplateField::IMAGE_SOURCE_BARCODE
                                : CustomTemplateField::IMAGE_SOURCE_UPLOAD;

                        $incomingBarcodeId = filled(
                            $field['barcodeId'] ??
                                ($field['barcode_id'] ?? null),
                        )
                            ? (int) ($field['barcodeId'] ??
                                $field['barcode_id'])
                            : null;

                        if (
                            $imageSourceType ===
                                CustomTemplateField::IMAGE_SOURCE_BARCODE &&
                            $incomingBarcodeId !== null &&
                            in_array($incomingBarcodeId, $validBarcodeIds, true)
                        ) {
                            $barcodeId = $incomingBarcodeId;
                        }

                        $newDataUrl = $field['uploadedImageDataUrl'] ?? null;
                        $incomingPath =
                            $field['uploadedImagePath'] ??
                            ($field['uploaded_image_path'] ?? null);

                        if (is_string($newDataUrl) && $newDataUrl !== '') {
                            $savedPath = $this->storeBase64Image(
                                $newDataUrl,
                                self::IMAGE_DIR,
                            );
                            if ($savedPath !== null) {
                                $newlyWrittenFiles[] = $savedPath;
                                $uploadedImagePath = $savedPath;
                            }
                        } elseif (blank($incomingPath)) {
                            // Gambar dihapus secara eksplisit dari UI
                            $uploadedImagePath = null;
                            $imageOriginalName = null;
                        } else {
                            // Jaga agar path selalu dalam folder aman custom-template-images/
                            $safeFilename = basename((string) $incomingPath);
                            $uploadedImagePath =
                                self::IMAGE_DIR.'/'.$safeFilename;
                        }
                    } else {
                        $uploadedImagePath = null;
                        $imageOriginalName = null;
                    }

                    $valueSource =
                        ($field['valueSource'] ??
                            ($field['value_source'] ??
                                CustomTemplateField::SOURCE_MANUAL)) ===
                        CustomTemplateField::SOURCE_AUTO
                            ? CustomTemplateField::SOURCE_AUTO
                            : CustomTemplateField::SOURCE_MANUAL;

                    $widgetPositions = $this->normalizeWidgetPositions(
                        $field['allWidgets'] ??
                            ($field['widget_positions'] ?? null),
                        $field['rect'] ?? null,
                    );

                    CustomTemplateField::updateOrCreate(
                        [
                            'custom_template_id' => $customTemplate->id,
                            'field_name' => $fieldName,
                        ],
                        [
                            'barcode_id' => $barcodeId,
                            'matched_column_key' => filled(
                                $field['matchedColumnKey'] ??
                                    ($field['matched_column_key'] ?? null),
                            )
                                ? (string) ($field['matchedColumnKey'] ??
                                    $field['matched_column_key'])
                                : null,
                            'value_source' => $mode === CustomTemplateField::MODE_TEXT
                                    ? $valueSource
                                    : CustomTemplateField::SOURCE_MANUAL,
                            'native_kind' => $nativeKind,
                            'mode' => $mode,
                            'is_multiline' => (bool) ($field['isMultiline'] ??
                                    ($field['is_multiline'] ?? false)),
                            'default_text' => (string) ($field['defaultText'] ??
                                    ($field['default_text'] ?? '')),
                            'text_value' => (string) ($field['textValue'] ??
                                    ($field['text_value'] ?? '')),
                            'image_source_type' => $imageSourceType,
                            'uploaded_image_path' => $uploadedImagePath,
                            'image_original_name' => $imageOriginalName,
                            'page_number' => max(
                                1,
                                (int) ($field['pageNumber'] ??
                                    ($field['page_number'] ?? 1)),
                            ),
                            'widget_positions' => $widgetPositions,
                            'sort_order' => $index,
                        ],
                    );
                }

                // Hapus field lama yang sudah tidak ada di hasil scan terbaru lewat Eloquent agar file fisiknya ikut terhapus
                $syncMissing = (bool) ($payload['sync_missing_fields'] ?? true);
                if ($syncMissing && $keptFieldNames !== []) {
                    $customTemplate
                        ->fields()
                        ->whereNotIn('field_name', $keptFieldNames)
                        ->get()
                        ->each->delete();
                }

                return $customTemplate->fresh([
                    'template',
                    'dataTemplate',
                    'dataTemplateRow',
                    'fields.barcode',
                ]);
            });
        } catch (Throwable $e) {
            if ($newlyWrittenFiles !== []) {
                Storage::disk('public')->delete($newlyWrittenFiles);
            }

            throw $e;
        }
    }

    /**
     * Mengubah baris CustomTemplateField menjadi array siap konsumsi Alpine.js.
     *
     * @return array<int, array<string, mixed>>
     */
    public function hydrateFieldsForClient(
        CustomTemplate $customTemplate,
    ): array {
        $customTemplate->loadMissing('fields.barcode');

        return $customTemplate->fields
            ->map(function (CustomTemplateField $field): array {
                $hasUploadedFile =
                    filled($field->uploaded_image_path) &&
                    Storage::disk('public')->exists(
                        $field->uploaded_image_path,
                    );

                $uploadedUrl = $hasUploadedFile
                    ? route(
                        'custom-templates.image',
                        [
                            'filename' => basename(
                                (string) $field->uploaded_image_path,
                            ),
                        ],
                        false,
                    )
                    : null;

                $barcode = $field->barcode;
                $hasBarcodeFile =
                    $barcode &&
                    filled($barcode->image_path) &&
                    Storage::disk('public')->exists($barcode->image_path);

                $positions =
                    is_array($field->widget_positions) &&
                    $field->widget_positions !== []
                        ? $field->widget_positions
                        : [
                            [
                                'pageIndex' => max(0, $field->page_number - 1),
                                'x' => 0,
                                'y' => 0,
                                'width' => 120,
                                'height' => 30,
                            ],
                        ];

                return [
                    'name' => $field->field_name,
                    'nativeKind' => $field->native_kind,
                    'mode' => $field->mode,
                    'matchedColumnKey' => $field->matched_column_key,
                    'valueSource' => $field->value_source,
                    'isMultiline' => $field->is_multiline,
                    'defaultText' => (string) ($field->default_text ?? ''),
                    'textValue' => (string) ($field->text_value ?? ''),
                    'imageSourceType' => $field->image_source_type ?:
                        CustomTemplateField::IMAGE_SOURCE_UPLOAD,
                    'uploadedImagePath' => $hasUploadedFile
                        ? $field->uploaded_image_path
                        : null,
                    'uploadedImageUrl' => $uploadedUrl,
                    'uploadedImageDataUrl' => null,
                    'imageFileName' => (string) ($field->image_original_name ?? ''),
                    'barcodeId' => $field->barcode_id
                        ? (string) $field->barcode_id
                        : '',
                    'barcodePreviewUrl' => $hasBarcodeFile
                        ? route(
                            'barcodes.image',
                            ['barcode' => $barcode->id],
                            false,
                        )
                        : null,
                    'barcodeLabel' => $barcode?->name ?? '',
                    'barcodeContent' => $barcode?->content ?? '',
                    'pageNumber' => $field->page_number,
                    'rect' => $positions[0],
                    'allWidgets' => $positions,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Daftar master template PDF AcroForm untuk dropdown.
     *
     * @return array<int, array{id: string, name: string, pdf_url: string}>
     */
    public function availableTemplates(?int $includeId = null): array
    {
        return Template::query()
            ->where(function ($query) use ($includeId): void {
                $query->where('is_active', true);
                if ($includeId !== null) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'file_path'])
            ->map(
                fn (Template $template): array => [
                    'id' => (string) $template->id,
                    'name' => $template->name,
                    'pdf_url' => route(
                        'templates.pdf',
                        ['template' => $template->id],
                        false,
                    ),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * Daftar master DataTemplate (tanpa memuat seluruh rows di initial payload agar tetap ringan).
     *
     * @return array<int, array{id: string, name: string, category: string, section_title: string|null, columns: array}>
     */
    public function availableDataTemplates(?int $includeId = null): array
    {
        return DataTemplate::query()
            ->where(function ($query) use ($includeId): void {
                $query->where('is_active', true);
                if ($includeId !== null) {
                    $query->orWhere('id', $includeId);
                }
            })
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'section_title', 'columns'])
            ->map(
                fn (DataTemplate $dt): array => [
                    'id' => (string) $dt->id,
                    'name' => $dt->name,
                    'category' => $dt->category,
                    'section_title' => $dt->section_title,
                    'columns' => is_array($dt->columns) ? $dt->columns : [],
                ],
            )
            ->values()
            ->all();
    }

    /**
     * Mengambil baris jadwal aktif untuk satu DataTemplate (dipanggil dinamis saat DataTemplate dipilih).
     *
     * @return array<int, array{id: string, row_label: string, lookup_key: string|null, data: array, lookup_map: array}>
     */
    public function rowsForDataTemplate(int $dataTemplateId): array
    {
        $dataTemplate = DataTemplate::query()->find($dataTemplateId);
        if (! $dataTemplate) {
            return [];
        }

        return $dataTemplate
            ->activeRows()
            ->get(['id', 'data_template_id', 'row_label', 'lookup_key', 'data'])
            ->map(
                fn (DataTemplateRow $row): array => [
                    'id' => (string) $row->id,
                    'row_label' => $row->row_label,
                    'lookup_key' => $row->lookup_key,
                    'data' => is_array($row->data) ? $row->data : [],
                    'lookup_map' => $this->matcher->buildLookupMap(
                        $dataTemplate,
                        $row,
                    ),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * Daftar master Barcode & QR Code siap pakai pada field bertipe Image.
     *
     * @return array<int, array{id: string, name: string, symbology: string, content: string, image_url: string|null}>
     */
    public function availableBarcodes(): array
    {
        return Barcode::query()
            ->orderBy('name')
            ->get(['id', 'name', 'symbology', 'content', 'image_path'])
            ->map(function (Barcode $barcode): array {
                $hasFile =
                    filled($barcode->image_path) &&
                    Storage::disk('public')->exists($barcode->image_path);

                return [
                    'id' => (string) $barcode->id,
                    'name' => $barcode->name,
                    'symbology' => $barcode->symbology,
                    'content' => $barcode->content,
                    'image_url' => $hasFile
                        ? route(
                            'barcodes.image',
                            ['barcode' => $barcode->id],
                            false,
                        )
                        : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Menyimpan gambar base64 data URL sebagai file fisik di disk public.
     */
    public function storeBase64Image(
        string $dataUrl,
        string $directory = self::IMAGE_DIR,
    ): ?string {
        if (
            ! preg_match(
                '/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/i',
                $dataUrl,
                $matches,
            )
        ) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > self::MAX_IMAGE_BYTES) {
            return null;
        }

        if (@getimagesizefromstring($binary) === false) {
            return null;
        }

        $ext =
            strtolower($matches[1]) === 'jpeg'
                ? 'jpg'
                : strtolower($matches[1]);
        $safeDir = trim($directory, '/');
        $path = $safeDir.'/'.Str::uuid()->toString().'.'.$ext;

        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    /**
     * @return array<int, array{pageIndex: int, x: int, y: int, width: int, height: int}>
     */
    protected function normalizeWidgetPositions(
        mixed $widgets,
        mixed $fallbackRect,
    ): array {
        $source =
            is_array($widgets) && $widgets !== []
                ? $widgets
                : (is_array($fallbackRect)
                    ? [$fallbackRect]
                    : []);

        if ($source === []) {
            return [
                [
                    'pageIndex' => 0,
                    'x' => 0,
                    'y' => 0,
                    'width' => 120,
                    'height' => 30,
                ],
            ];
        }

        return collect($source)
            ->filter(fn ($item): bool => is_array($item))
            ->map(
                fn (array $loc): array => [
                    'pageIndex' => max(0, (int) ($loc['pageIndex'] ?? 0)),
                    'x' => (int) round((float) ($loc['x'] ?? 0)),
                    'y' => (int) round((float) ($loc['y'] ?? 0)),
                    'width' => max(
                        1,
                        (int) round((float) ($loc['width'] ?? 120)),
                    ),
                    'height' => max(
                        1,
                        (int) round((float) ($loc['height'] ?? 30)),
                    ),
                ],
            )
            ->values()
            ->all();
    }
}
