<?php

namespace App\Filament\Resources\CustomTemplates\Pages\Concerns;

use App\Filament\Concerns\HasFilamentNotifications;
use App\Filament\Resources\Barcodes\BarcodeResource;
use App\Filament\Resources\CustomTemplates\CustomTemplateResource;
use App\Filament\Resources\DataTemplates\DataTemplateResource;
use App\Filament\Resources\Templates\TemplateResource;
use App\Models\Barcode;
use App\Models\CustomTemplate;
use App\Models\CustomTemplateField;
use App\Models\DataTemplate;
use App\Models\DataTemplateRow;
use App\Models\Template;
use App\Services\CustomTemplateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

trait HandlesCustomTemplateWorkspace
{
    use HasFilamentNotifications;

    /**
     * Payload konfigurasi awal untuk Alpine.js di halaman Create dan Edit.
     *
     * @return array<string, mixed>
     */
    public function buildWorkspaceConfig(?CustomTemplate $record = null): array
    {
        if ($record !== null) {
            $record->loadMissing(['fields']);
        }

        $templates = Template::query()
            ->where(function ($query) use ($record): void {
                $query->where('is_active', true);

                if ($record !== null && $record->template_id !== null) {
                    $query->orWhere('id', $record->template_id);
                }
            })
            ->orderBy('name')
            ->get()
            ->map(function (Template $template): array {
                $hasFile =
                    filled($template->file_path) &&
                    Storage::disk('public')->exists($template->file_path);

                return [
                    'id' => (int) $template->id,
                    'name' => (string) $template->name,
                    'page_count' => (int) ($template->page_count ?? 0),
                    'pdf_url' => $hasFile
                        ? route(
                            'templates.pdf',
                            ['template' => $template->id],
                            false,
                        )
                        : null,
                    'acroform_schema' => is_array($template->acroform_schema)
                        ? array_values($template->acroform_schema)
                        : [],
                ];
            })
            ->values()
            ->all();

        $dataTemplates = DataTemplate::query()
            ->where(function ($query) use ($record): void {
                $query->where('is_active', true);

                if ($record !== null && $record->data_template_id !== null) {
                    $query->orWhere('id', $record->data_template_id);
                }
            })
            ->orderBy('name')
            ->get()
            ->map(
                fn (DataTemplate $dataTemplate): array => [
                    'id' => (int) $dataTemplate->id,
                    'name' => (string) $dataTemplate->name,
                    'slug' => (string) ($dataTemplate->slug ?? ''),
                    'category' => (string) ($dataTemplate->category ?? ''),
                    'primary_display_key' => (string) ($dataTemplate->primary_display_key ?? ''),
                    'section_title' => (string) ($dataTemplate->section_title ?? ''),
                    'columns' => is_array($dataTemplate->columns)
                        ? array_values($dataTemplate->columns)
                        : [],
                    'edit_url' => DataTemplateResource::getUrl('edit', [
                        'record' => $dataTemplate,
                    ]),
                ],
            )
            ->values()
            ->all();

        $barcodeRecords = Barcode::query()->orderBy('name')->get();

        $barcodes = $this->mapBarcodesForClient($barcodeRecords);
        $barcodesById = collect($barcodes)->keyBy('id')->all();

        $selectedTemplatePdfUrl = null;
        if ($record !== null && $record->template_id !== null) {
            $selectedTemplate = collect($templates)->firstWhere(
                'id',
                (int) $record->template_id,
            );
            $selectedTemplatePdfUrl = $selectedTemplate['pdf_url'] ?? null;
        }

        $initialFields =
            $record !== null
                ? $record->fields
                    ->sortBy('sort_order')
                    ->map(
                        fn (
                            CustomTemplateField $field,
                        ): array => $this->formatFieldForClient(
                            $field,
                            $barcodesById,
                        ),
                    )
                    ->values()
                    ->all()
                : [];

        $initialRows =
            $record !== null && $record->data_template_id !== null
                ? $this->loadDataTemplateRows(
                    (int) $record->data_template_id,
                    notifyOnError: false,
                )
                : [];

        $recordTitle = (string) ($record?->title ?? '');

        return [
            'isEditMode' => $record !== null,
            'listUrl' => CustomTemplateResource::getUrl('index'),
            'createTemplateUrl' => class_exists(TemplateResource::class)
                ? TemplateResource::getUrl('create')
                : null,
            'createDataTemplateUrl' => DataTemplateResource::getUrl('create'),
            'createBarcodeUrl' => class_exists(BarcodeResource::class)
                ? BarcodeResource::getUrl('create')
                : null,
            'templates' => $templates,
            'dataTemplates' => $dataTemplates,
            'barcodes' => $barcodes,
            'initialRows' => $initialRows,
            'initialState' => [
                'title' => $recordTitle,
                'pdf_url' => $selectedTemplatePdfUrl,
                'template_id' => $record?->template_id !== null
                        ? (int) $record->template_id
                        : null,
                'data_template_id' => $record?->data_template_id !== null
                        ? (int) $record->data_template_id
                        : null,
                'data_template_row_id' => $record?->data_template_row_id !== null
                        ? (int) $record->data_template_row_id
                        : null,
                'status' => (string) ($record?->status ?? 'draft'),
                'flatten_pdf' => $record !== null ? (bool) $record->flatten_pdf : true,
                'notes' => (string) ($record?->notes ?? ''),
                'fields' => $initialFields,
            ],
        ];
    }

    /**
     * Memuat daftar baris aktif dari Data Template beserta lookup_map untuk auto-fill AcroForm.
     *
     * @return array<int, array<string, mixed>>
     */
    public function loadDataTemplateRows(
        ?int $dataTemplateId,
        bool $notifyOnError = true,
    ): array {
        if ($dataTemplateId === null || $dataTemplateId <= 0) {
            return [];
        }

        $dataTemplate = DataTemplate::query()->find($dataTemplateId);

        if ($dataTemplate === null) {
            if ($notifyOnError) {
                $this->sendFilamentNotification(
                    'warning',
                    'Data Template tidak tersedia',
                    'Data Template yang dipilih tidak ditemukan.',
                );
            }

            return [];
        }

        $columns = is_array($dataTemplate->columns)
            ? $dataTemplate->columns
            : [];

        return $dataTemplate
            ->rows()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(
                fn (DataTemplateRow $row): array => [
                    'id' => (int) $row->id,
                    'row_label' => (string) $row->row_label,
                    'lookup_key' => (string) ($row->lookup_key ?? ''),
                    'sort_order' => (int) $row->sort_order,
                    'data' => is_array($row->data) ? $row->data : [],
                    'lookup_map' => $this->buildRowLookupMap($columns, $row),
                ],
            )
            ->values()
            ->all();
    }

    /**
     * Bangun peta pencocokan ketat (snake_case key dan label kolom -> nilai) untuk auto-fill di browser.
     *
     * @param  array<int, mixed>  $columns
     * @return array<string, array{column_key: string, value: string}>
     */
    protected function buildRowLookupMap(
        array $columns,
        DataTemplateRow $row,
    ): array {
        $rawData = is_array($row->data) ? $row->data : [];
        $map = [];

        $normalize = static function (?string $value): string {
            $normalized = strtolower(trim((string) $value));
            $normalized = (string) preg_replace(
                '/[^a-z0-9]+/',
                '_',
                $normalized,
            );

            return trim($normalized, '_');
        };

        $toString = static function (mixed $value): ?string {
            if ($value === null || is_array($value) || is_object($value)) {
                return null;
            }

            $stringValue = is_bool($value)
                ? ($value
                    ? '1'
                    : '0')
                : (string) $value;

            return trim($stringValue) === '' ? null : $stringValue;
        };

        foreach ($columns as $col) {
            if (! is_array($col)) {
                continue;
            }

            $colKey = trim((string) ($col['key'] ?? ''));
            $colLabel = trim((string) ($col['label'] ?? ''));

            if ($colKey === '' || ! array_key_exists($colKey, $rawData)) {
                continue;
            }

            $stringValue = $toString($rawData[$colKey]);
            if ($stringValue === null) {
                continue;
            }

            $entry = [
                'column_key' => $colKey,
                'value' => $stringValue,
            ];

            $normKey = $normalize($colKey);
            if ($normKey !== '') {
                $map[$normKey] = $entry;
            }

            $normLabel = $normalize($colLabel);
            if ($normLabel !== '' && ! isset($map[$normLabel])) {
                $map[$normLabel] = $entry;
            }
        }

        foreach ($rawData as $rawKey => $rawValue) {
            $stringValue = $toString($rawValue);
            if ($stringValue === null) {
                continue;
            }

            $normKey = $normalize((string) $rawKey);
            if ($normKey !== '' && ! isset($map[$normKey])) {
                $map[$normKey] = [
                    'column_key' => (string) $rawKey,
                    'value' => $stringValue,
                ];
            }
        }

        return $map;
    }

    /**
     * Validasi dan penyimpanan Custom Template beserta seluruh field dinamis dan gambar.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function persistWorkspacePayload(
        array $payload,
        ?CustomTemplate $existing = null,
    ): array {
        $normalized = $this->normalizeIncomingPayload($payload);

        $validator = Validator::make(
            $normalized,
            [
                'title' => ['required', 'string', 'max:255'],
                'template_id' => ['required', 'integer', 'exists:templates,id'],
                'data_template_id' => [
                    'nullable',
                    'integer',
                    'exists:data_templates,id',
                ],
                'data_template_row_id' => ['nullable', 'integer'],
                'status' => [
                    'nullable',
                    'string',
                    Rule::in(['draft', 'final', 'archived']),
                ],
                'flatten_pdf' => ['boolean'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'fields' => ['nullable', 'array'],
                'fields.*.field_name' => ['required', 'string', 'max:255'],
                'fields.*.label' => ['nullable', 'string', 'max:255'],
                'fields.*.native_kind' => [
                    'nullable',
                    'string',
                    Rule::in(['PDFTextField', 'PDFButton']),
                ],
                'fields.*.mode' => [
                    'nullable',
                    'string',
                    Rule::in(['text', 'image']),
                ],
                'fields.*.image_source' => [
                    'nullable',
                    'string',
                    Rule::in(['manual', 'upload', 'barcode']),
                ],
                'fields.*.barcode_id' => [
                    'nullable',
                    'integer',
                    'exists:barcodes,id',
                ],
                'fields.*.text_value' => ['nullable', 'string', 'max:5000'],
                'fields.*.font_family' => [
                    'nullable',
                    'string',
                    Rule::in(['default', 'helvetica', 'times', 'courier']),
                ],
                'fields.*.font_style' => [
                    'nullable',
                    'string',
                    Rule::in(['regular', 'bold', 'italic', 'bold_italic']),
                ],
                'fields.*.font_size' => [
                    'nullable',
                    'numeric',
                    'min:0',
                    'max:200',
                ],
                'fields.*.image_data_url' => ['nullable', 'string'],
                'fields.*.remove_image' => ['boolean'],
                'fields.*.page_number' => ['nullable', 'integer', 'min:1'],
                'fields.*.is_multiline' => ['boolean'],
                'fields.*.is_auto_filled' => ['boolean'],
                'fields.*.mapped_column_key' => [
                    'nullable',
                    'string',
                    'max:100',
                ],
                'fields.*.widget_rect' => ['nullable', 'array'],
                'fields.*.sort_order' => ['nullable', 'integer', 'min:0'],
            ],
            [
                'title.required' => 'Nama dokumen wajib diisi.',
                'template_id.required' => 'Template PDF wajib dipilih.',
                'template_id.exists' => 'Template PDF yang dipilih tidak ditemukan.',
                'data_template_id.exists' => 'Data otomatis yang dipilih tidak ditemukan.',
                'status.in' => 'Status dokumen tidak dikenali.',
                'fields.*.field_name.required' => 'Setiap bagian isian wajib memiliki nama field.',
                'fields.*.barcode_id.exists' => 'Barcode yang dipilih tidak ditemukan.',
            ],
        );

        if ($validator->fails()) {
            $message = $validator->errors()->first();
            $this->sendFilamentNotification(
                'danger',
                'Validasi gagal',
                $message,
            );

            return [
                'ok' => false,
                'message' => $message,
            ];
        }

        $dataTemplateId = $normalized['data_template_id'];
        $dataTemplateRowId = $normalized['data_template_row_id'];

        if ($dataTemplateRowId !== null) {
            if ($dataTemplateId === null) {
                $message =
                    'Pilih data otomatis terlebih dahulu sebelum menentukan data.';
                $this->sendFilamentNotification(
                    'danger',
                    'Validasi gagal',
                    $message,
                );

                return [
                    'ok' => false,
                    'message' => $message,
                ];
            }

            $rowExists = DataTemplateRow::query()
                ->where('id', $dataTemplateRowId)
                ->where('data_template_id', $dataTemplateId)
                ->exists();

            if (! $rowExists) {
                $message =
                    'Data yang dipilih tidak sesuai dengan data otomatis.';
                $this->sendFilamentNotification(
                    'danger',
                    'Validasi gagal',
                    $message,
                );

                return [
                    'ok' => false,
                    'message' => $message,
                ];
            }
        }

        $existingFieldsByName =
            $existing !== null
                ? $existing->fields()->get()->keyBy('field_name')
                : collect();

        $service = app(CustomTemplateService::class);
        $rawFields = is_array($normalized['fields'] ?? null)
            ? $normalized['fields']
            : [];

        $preparedFields = [];
        $seenFieldNames = [];
        $newlyStoredPaths = [];
        $pathsToDeleteAfterCommit = [];
        $keptImagePaths = [];

        foreach ($rawFields as $index => $item) {
            $fieldName = trim((string) ($item['field_name'] ?? ''));
            if ($fieldName === '' || isset($seenFieldNames[$fieldName])) {
                continue;
            }
            $seenFieldNames[$fieldName] = true;

            /** @var CustomTemplateField|null $previousField */
            $previousField = $existingFieldsByName->get($fieldName);
            $oldImagePath = $previousField?->image_path;

            $nativeKind =
                ($item['native_kind'] ?? 'PDFTextField') === 'PDFButton'
                    ? 'PDFButton'
                    : 'PDFTextField';
            $mode =
                ($item['mode'] ??
                    ($nativeKind === 'PDFButton' ? 'image' : 'text')) ===
                'image'
                    ? 'image'
                    : 'text';

            $rawImageSource = (string) ($item['image_source'] ?? 'upload');
            $imageSource = in_array(
                $rawImageSource,
                ['manual', 'upload', 'barcode'],
                true,
            )
                ? $rawImageSource
                : 'upload';

            $barcodeId =
                $mode === 'image' &&
                $imageSource === 'barcode' &&
                $item['barcode_id'] !== null
                    ? (int) $item['barcode_id']
                    : null;

            $incomingDataUrl = $item['image_data_url'] ?? null;
            $removeImage = (bool) ($item['remove_image'] ?? false);
            $resolvedImagePath = $oldImagePath;

            if ($mode === 'image' && $imageSource !== 'barcode') {
                if (is_string($incomingDataUrl) && $incomingDataUrl !== '') {
                    $storedPath = $service->storeBase64Image(
                        $incomingDataUrl,
                        'custom-template-images',
                    );

                    if ($storedPath === null) {
                        $this->deletePublicFiles($newlyStoredPaths);
                        $message = "Gambar untuk bagian \"{$fieldName}\" tidak valid atau melebihi batas ukuran 5 MB.";
                        $this->sendFilamentNotification(
                            'danger',
                            'Validasi gambar gagal',
                            $message,
                        );

                        return [
                            'ok' => false,
                            'message' => $message,
                        ];
                    }

                    $newlyStoredPaths[] = $storedPath;
                    $resolvedImagePath = $storedPath;

                    if (
                        filled($oldImagePath) &&
                        $oldImagePath !== $storedPath
                    ) {
                        $pathsToDeleteAfterCommit[] = $oldImagePath;
                    }
                } elseif ($removeImage) {
                    $resolvedImagePath = null;

                    if (filled($oldImagePath)) {
                        $pathsToDeleteAfterCommit[] = $oldImagePath;
                    }
                }
            } else {
                $resolvedImagePath = null;

                if (filled($oldImagePath)) {
                    $pathsToDeleteAfterCommit[] = $oldImagePath;
                }
            }

            if (filled($resolvedImagePath)) {
                $keptImagePaths[] = $resolvedImagePath;
            }

            $fontFamily = in_array(
                $item['font_family'] ?? 'default',
                ['default', 'helvetica', 'times', 'courier'],
                true,
            )
                ? (string) $item['font_family']
                : 'default';

            $fontStyle = in_array(
                $item['font_style'] ?? 'regular',
                ['regular', 'bold', 'italic', 'bold_italic'],
                true,
            )
                ? (string) $item['font_style']
                : 'regular';

            $rawFontSize = $item['font_size'] ?? null;
            $fontSize =
                $rawFontSize !== null &&
                $rawFontSize !== '' &&
                is_numeric($rawFontSize)
                    ? (float) $rawFontSize
                    : null;

            $preparedFields[] = [
                'field_name' => $fieldName,
                'label' => filled($item['label'] ?? null)
                    ? trim((string) $item['label'])
                    : $fieldName,
                'native_kind' => $nativeKind,
                'mode' => $mode,
                'image_source' => $mode === 'image' ? $imageSource : null,
                'barcode_id' => $barcodeId,
                'text_value' => $mode === 'text'
                        ? (string) ($item['text_value'] ?? '')
                        : null,
                'font_family' => $mode === 'text' ? $fontFamily : null,
                'font_style' => $mode === 'text' ? $fontStyle : null,
                'font_size' => $mode === 'text' ? $fontSize : null,
                'image_path' => $resolvedImagePath,
                'page_number' => max(1, (int) ($item['page_number'] ?? 1)),
                'is_multiline' => (bool) ($item['is_multiline'] ?? false),
                'is_auto_filled' => (bool) ($item['is_auto_filled'] ?? false),
                'mapped_column_key' => filled(
                    $item['mapped_column_key'] ?? null,
                )
                    ? trim((string) $item['mapped_column_key'])
                    : null,
                'widget_rect' => is_array($item['widget_rect'] ?? null)
                    ? $item['widget_rect']
                    : null,
                'sort_order' => isset($item['sort_order'])
                    ? max(0, (int) $item['sort_order'])
                    : $index + 1,
            ];
        }

        $keptFieldNames = array_keys($seenFieldNames);
        foreach ($existingFieldsByName as $name => $oldField) {
            if (
                ! in_array($name, $keptFieldNames, true) &&
                filled($oldField->image_path)
            ) {
                $pathsToDeleteAfterCommit[] = $oldField->image_path;
            }
        }

        try {
            $saved = DB::transaction(function () use (
                $normalized,
                $existing,
                $dataTemplateId,
                $dataTemplateRowId,
                $preparedFields,
                $keptFieldNames,
            ): CustomTemplate {
                $customTemplate = $existing ?? new CustomTemplate;
                $customTemplate->title = trim((string) $normalized['title']);
                $customTemplate->template_id = (int) $normalized['template_id'];
                $customTemplate->data_template_id = $dataTemplateId;
                $customTemplate->data_template_row_id = $dataTemplateRowId;
                $customTemplate->status =
                    (string) ($normalized['status'] ?? 'draft');
                $customTemplate->flatten_pdf =
                    (bool) ($normalized['flatten_pdf'] ?? true);
                $customTemplate->notes = filled($normalized['notes'] ?? null)
                    ? trim((string) $normalized['notes'])
                    : null;

                if (
                    $existing === null &&
                    Schema::hasColumn($customTemplate->getTable(), 'user_id')
                ) {
                    $customTemplate->user_id = auth()->id();
                }

                $customTemplate->save();

                if ($keptFieldNames === []) {
                    $customTemplate->fields()->delete();
                } else {
                    $customTemplate
                        ->fields()
                        ->whereNotIn('field_name', $keptFieldNames)
                        ->delete();
                }

                foreach ($preparedFields as $fieldData) {
                    $customTemplate
                        ->fields()
                        ->updateOrCreate(
                            ['field_name' => $fieldData['field_name']],
                            $fieldData,
                        );
                }

                return $customTemplate;
            });
        } catch (Throwable $e) {
            $this->deletePublicFiles($newlyStoredPaths);

            throw $e;
        }

        $safePathsToDelete = array_values(
            array_diff(
                array_unique($pathsToDeleteAfterCommit),
                $keptImagePaths,
            ),
        );
        $this->deletePublicFiles($safePathsToDelete);

        if ($existing === null) {
            $this->sendFilamentNotification(
                'success',
                'Dokumen berhasil disimpan.',
            );

            $this->redirect(
                CustomTemplateResource::getUrl('edit', ['record' => $saved]),
                navigate: false,
            );

            return [
                'ok' => true,
                'id' => $saved->id,
            ];
        }

        $savedFields = $saved->fields()->orderBy('sort_order')->get();
        $barcodeIds = $savedFields
            ->pluck('barcode_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $barcodesById =
            $barcodeIds !== []
                ? collect(
                    $this->mapBarcodesForClient(
                        Barcode::query()->whereIn('id', $barcodeIds)->get(),
                    ),
                )
                    ->keyBy('id')
                    ->all()
                : [];

        $formattedFields = $savedFields
            ->map(
                fn (
                    CustomTemplateField $field,
                ): array => $this->formatFieldForClient($field, $barcodesById),
            )
            ->values()
            ->all();

        $message = 'Perubahan dokumen berhasil disimpan.';
        $this->sendFilamentNotification('success', $message);

        return [
            'ok' => true,
            'message' => $message,
            'status' => (string) $saved->status,
            'fields' => $formattedFields,
        ];
    }

    /**
     * Normalisasi payload dari Alpine.js (mendukung key camelCase Blade maupun snake_case).
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function normalizeIncomingPayload(array $payload): array
    {
        $rawTitle = $payload['title'] ?? ($payload['name'] ?? '');
        $rawDataTemplateId = $payload['data_template_id'] ?? null;
        $rawDataTemplateRowId = $payload['data_template_row_id'] ?? null;

        $rawFields = is_array($payload['fields'] ?? null)
            ? $payload['fields']
            : [];
        $normalizedFields = [];

        foreach ($rawFields as $item) {
            if (! is_array($item)) {
                continue;
            }

            $rawBarcodeId = $item['barcode_id'] ?? ($item['barcodeId'] ?? null);
            $rawMappedKey =
                $item['mapped_column_key'] ??
                ($item['matchedColumnKey'] ?? null);
            $rawDataUrl =
                $item['image_data_url'] ??
                ($item['uploadedImageDataUrl'] ?? null);
            $imageDataUrl =
                is_string($rawDataUrl) && $rawDataUrl !== ''
                    ? $rawDataUrl
                    : null;

            if (array_key_exists('remove_image', $item)) {
                $removeImage = (bool) $item['remove_image'];
            } elseif (array_key_exists('uploadedImagePath', $item)) {
                $removeImage =
                    blank($item['uploadedImagePath']) && $imageDataUrl === null;
            } else {
                $removeImage = false;
            }

            $pageNumber = max(
                1,
                (int) ($item['page_number'] ?? ($item['pageNumber'] ?? 1)),
            );

            $widgetRect = null;
            if (is_array($item['widget_rect'] ?? null)) {
                $widgetRect = $item['widget_rect'];
            } elseif (is_array($item['rect'] ?? null)) {
                $rect = $item['rect'];
                $allWidgets =
                    is_array($item['allWidgets'] ?? null) &&
                    $item['allWidgets'] !== []
                        ? array_values($item['allWidgets'])
                        : [$rect];

                $widgetRect = [
                    'pageIndex' => (int) ($rect['pageIndex'] ?? $pageNumber - 1),
                    'x' => (int) round((float) ($rect['x'] ?? 0)),
                    'y' => (int) round((float) ($rect['y'] ?? 0)),
                    'width' => (int) round((float) ($rect['width'] ?? 120)),
                    'height' => (int) round((float) ($rect['height'] ?? 30)),
                    'allWidgets' => $allWidgets,
                ];
            }

            $isAutoFilled = array_key_exists('is_auto_filled', $item)
                ? (bool) $item['is_auto_filled']
                : ($item['valueSource'] ?? 'manual') === 'auto';

            $rawFontSize = $item['font_size'] ?? ($item['fontSize'] ?? null);
            $fontSize =
                $rawFontSize !== null &&
                $rawFontSize !== '' &&
                is_numeric($rawFontSize)
                    ? (float) $rawFontSize
                    : null;

            $normalizedFields[] = [
                'field_name' => (string) ($item['field_name'] ?? ($item['name'] ?? '')),
                'label' => $item['label'] ?? null,
                'native_kind' => $item['native_kind'] ??
                    ($item['nativeKind'] ?? 'PDFTextField'),
                'mode' => $item['mode'] ?? null,
                'image_source' => $item['image_source'] ??
                    ($item['imageSourceType'] ?? 'upload'),
                'barcode_id' => filled($rawBarcodeId)
                    ? (int) $rawBarcodeId
                    : null,
                'text_value' => (string) ($item['text_value'] ??
                        ($item['textValue'] ?? '')),
                'font_family' => $item['font_family'] ?? ($item['fontFamily'] ?? 'default'),
                'font_style' => $item['font_style'] ?? ($item['fontStyle'] ?? 'regular'),
                'font_size' => $fontSize,
                'image_data_url' => $imageDataUrl,
                'remove_image' => $removeImage,
                'page_number' => $pageNumber,
                'is_multiline' => (bool) ($item['is_multiline'] ??
                        ($item['isMultiline'] ?? false)),
                'is_auto_filled' => $isAutoFilled,
                'mapped_column_key' => filled($rawMappedKey)
                    ? trim((string) $rawMappedKey)
                    : null,
                'widget_rect' => $widgetRect,
                'sort_order' => isset($item['sort_order'])
                    ? (int) $item['sort_order']
                    : null,
            ];
        }

        return [
            'title' => (string) $rawTitle,
            'template_id' => filled($payload['template_id'] ?? null)
                ? (int) $payload['template_id']
                : null,
            'data_template_id' => filled($rawDataTemplateId)
                ? (int) $rawDataTemplateId
                : null,
            'data_template_row_id' => filled($rawDataTemplateRowId)
                ? (int) $rawDataTemplateRowId
                : null,
            'status' => filled($payload['status'] ?? null)
                ? (string) $payload['status']
                : 'draft',
            'flatten_pdf' => (bool) ($payload['flatten_pdf'] ?? true),
            'notes' => filled($payload['notes'] ?? null)
                ? (string) $payload['notes']
                : null,
            'fields' => $normalizedFields,
        ];
    }

    /**
     * Format satu record CustomTemplateField ke struktur array yang dipakai manage-custom-template.blade.php.
     *
     * @param  array<int, array<string, mixed>>  $barcodesById
     * @return array<string, mixed>
     */
    protected function formatFieldForClient(
        CustomTemplateField $field,
        array $barcodesById = [],
    ): array {
        $hasImage =
            filled($field->image_path) &&
            Storage::disk('public')->exists($field->image_path);

        $imageUrl = null;
        if ($hasImage) {
            $imageUrl = Route::has('custom-templates.field-image')
                ? route(
                    'custom-templates.field-image',
                    ['field' => $field->id],
                    false,
                )
                : Storage::disk('public')->url($field->image_path);
        }

        $pageNumber = max(1, (int) ($field->page_number ?? 1));
        $rawRect = is_array($field->widget_rect) ? $field->widget_rect : [];

        if (isset($rawRect[0]) && is_array($rawRect[0])) {
            $allWidgets = array_values($rawRect);
            $first = $allWidgets[0];
        } else {
            $first = [
                'pageIndex' => (int) ($rawRect['pageIndex'] ?? $pageNumber - 1),
                'x' => (int) round((float) ($rawRect['x'] ?? 0)),
                'y' => (int) round((float) ($rawRect['y'] ?? 0)),
                'width' => (int) round((float) ($rawRect['width'] ?? 120)),
                'height' => (int) round((float) ($rawRect['height'] ?? 30)),
            ];
            $allWidgets =
                isset($rawRect['allWidgets']) &&
                is_array($rawRect['allWidgets']) &&
                $rawRect['allWidgets'] !== []
                    ? array_values($rawRect['allWidgets'])
                    : [$first];
        }

        $primaryRect = [
            'pageIndex' => (int) ($first['pageIndex'] ?? $pageNumber - 1),
            'x' => (int) round((float) ($first['x'] ?? 0)),
            'y' => (int) round((float) ($first['y'] ?? 0)),
            'width' => (int) round((float) ($first['width'] ?? 120)),
            'height' => (int) round((float) ($first['height'] ?? 30)),
        ];

        $barcodeInfo =
            $field->barcode_id !== null
                ? $barcodesById[(int) $field->barcode_id] ?? null
                : null;

        $imageSourceType =
            ($field->image_source ?? 'upload') === 'barcode'
                ? 'barcode'
                : 'upload';

        $fontSize =
            $field->font_size !== null && $field->font_size !== ''
                ? (float) $field->font_size
                : null;

        return [
            'id' => (int) $field->id,
            'name' => (string) $field->field_name,
            'label' => (string) ($field->label ?? $field->field_name),
            'nativeKind' => (string) ($field->native_kind ?? 'PDFTextField'),
            'mode' => (string) ($field->mode ?? 'text'),
            'matchedColumnKey' => filled($field->mapped_column_key)
                ? (string) $field->mapped_column_key
                : null,
            'valueSource' => ((bool) ($field->is_auto_filled ?? false))
                ? 'auto'
                : 'manual',
            'isMultiline' => (bool) ($field->is_multiline ?? false),
            'defaultText' => '',
            'textValue' => (string) ($field->text_value ?? ''),
            'fontFamily' => (string) ($field->font_family ?? 'default'),
            'fontStyle' => (string) ($field->font_style ?? 'regular'),
            'fontSize' => $fontSize,
            'imageSourceType' => $imageSourceType,
            'uploadedImagePath' => $hasImage
                ? (string) $field->image_path
                : null,
            'uploadedImageUrl' => $imageUrl,
            'uploadedImageDataUrl' => null,
            'imageFileName' => $hasImage
                ? basename((string) $field->image_path)
                : '',
            'barcodeId' => $field->barcode_id !== null ? (string) $field->barcode_id : '',
            'barcodePreviewUrl' => $barcodeInfo['image_url'] ?? null,
            'barcodeLabel' => $barcodeInfo['name'] ?? '',
            'barcodeContent' => $barcodeInfo['content'] ?? '',
            'pageNumber' => $pageNumber,
            'rect' => $primaryRect,
            'allWidgets' => $allWidgets,
            'sortOrder' => (int) ($field->sort_order ?? 0),
        ];
    }

    /**
     * Format koleksi Barcode menjadi array ringkas untuk Alpine.js.
     *
     * @param  iterable<int, Barcode>  $barcodes
     * @return array<int, array<string, mixed>>
     */
    protected function mapBarcodesForClient(iterable $barcodes): array
    {
        $result = [];

        foreach ($barcodes as $barcode) {
            $hasImage =
                filled($barcode->image_path) &&
                Storage::disk('public')->exists($barcode->image_path);

            $result[] = [
                'id' => (int) $barcode->id,
                'name' => (string) $barcode->name,
                'symbology' => (string) $barcode->symbology,
                'content' => (string) $barcode->content,
                'image_url' => $hasImage
                    ? route(
                        'barcodes.image',
                        ['barcode' => $barcode->id],
                        false,
                    )
                    : null,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $paths
     */
    protected function deletePublicFiles(array $paths): void
    {
        $filtered = array_values(
            array_filter(
                array_unique($paths),
                fn ($path): bool => filled($path),
            ),
        );

        if ($filtered !== []) {
            Storage::disk('public')->delete($filtered);
        }
    }
}
