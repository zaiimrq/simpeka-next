<?php

namespace App\Filament\Resources\CustomTemplates\Pages\Concerns;

use App\Filament\Resources\Barcodes\BarcodeResource;
use App\Filament\Resources\CustomTemplates\CustomTemplateResource;
use App\Filament\Resources\DataTemplates\DataTemplateResource;
use App\Filament\Resources\Templates\TemplateResource;
use App\Models\CustomTemplate;
use App\Services\CustomTemplateService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

trait HandlesCustomTemplateWorkspace
{
    /**
     * Dipanggil Alpine saat user memilih Data Template di dropdown.
     *
     * @return array<int, array<string, mixed>>
     */
    public function loadDataTemplateRows(int $dataTemplateId): array
    {
        if ($dataTemplateId <= 0) {
            return [];
        }

        return app(CustomTemplateService::class)->rowsForDataTemplate(
            $dataTemplateId,
        );
    }

    /**
     * Menyiapkan payload awal workspace untuk @js() tanpa bergantung pada magic property caching.
     *
     * @return array<string, mixed>
     */
    public function buildWorkspaceConfig(?CustomTemplate $record = null): array
    {
        $service = app(CustomTemplateService::class);
        $dataTemplates = array_map(
            fn (array $dt): array => array_merge($dt, [
                'edit_url' => DataTemplateResource::getUrl('edit', [
                    'record' => (int) $dt['id'],
                ]),
            ]),
            $service->availableDataTemplates($record?->data_template_id),
        );

        $barcodeResourceClass =
            BarcodeResource::class;
        $barcodeCreateUrl = class_exists($barcodeResourceClass)
            ? $barcodeResourceClass::getUrl('create')
            : null;

        if ($record) {
            $record->loadMissing([
                'template',
                'dataTemplate',
                'dataTemplateRow',
                'fields.barcode',
            ]);

            $initialState = [
                'title' => (string) $record->title,
                'template_id' => (string) $record->template_id,
                'data_template_id' => $record->data_template_id
                    ? (string) $record->data_template_id
                    : '',
                'data_template_row_id' => $record->data_template_row_id
                    ? (string) $record->data_template_row_id
                    : '',
                'status' => (string) $record->status,
                'flatten_pdf' => (bool) $record->flatten_pdf,
                'notes' => (string) ($record->notes ?? ''),
                'pdf_url' => $record->template
                    ? route(
                        'templates.pdf',
                        ['template' => $record->template->id],
                        false,
                    )
                    : null,
                'fields' => $service->hydrateFieldsForClient($record),
            ];

            $initialRows = $record->data_template_id
                ? $service->rowsForDataTemplate($record->data_template_id)
                : [];
        } else {
            $initialState = [
                'title' => '',
                'template_id' => '',
                'data_template_id' => '',
                'data_template_row_id' => '',
                'status' => CustomTemplate::STATUS_DRAFT,
                'flatten_pdf' => true,
                'notes' => '',
                'pdf_url' => null,
                'fields' => [],
            ];

            $initialRows = [];
        }

        return [
            'initialState' => $initialState,
            'initialRows' => $initialRows,
            'templates' => $service->availableTemplates($record?->template_id),
            'dataTemplates' => $dataTemplates,
            'barcodes' => $service->availableBarcodes(),
            'isEditMode' => $record !== null,
            'listUrl' => CustomTemplateResource::getUrl('index'),
            'createTemplateUrl' => TemplateResource::getUrl('create'),
            'createDataTemplateUrl' => DataTemplateResource::getUrl('create'),
            'createBarcodeUrl' => $barcodeCreateUrl,
        ];
    }

    /**
     * Validasi eksplisit dan penyimpanan CustomTemplate beserta seluruh baris CustomTemplateField.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function persistWorkspacePayload(
        array $payload,
        ?CustomTemplate $existing = null,
    ): array {
        $validator = Validator::make(
            $payload,
            [
                'title' => ['required', 'string', 'max:255'],
                'template_id' => ['required', 'integer', 'exists:templates,id'],
                'data_template_id' => [
                    'nullable',
                    'integer',
                    'exists:data_templates,id',
                ],
                'data_template_row_id' => [
                    'nullable',
                    'integer',
                    'exists:data_template_rows,id',
                ],
                'status' => [
                    'required',
                    Rule::in([
                        CustomTemplate::STATUS_DRAFT,
                        CustomTemplate::STATUS_FINAL,
                    ]),
                ],
                'flatten_pdf' => ['boolean'],
                'notes' => ['nullable', 'string', 'max:2000'],
                'sync_missing_fields' => ['boolean'],
                'fields' => ['required', 'array', 'min:1'],
            ],
            [
                'title.required' => 'Judul Custom Template wajib diisi.',
                'template_id.required' => 'Pilih Template PDF terlebih dahulu.',
                'template_id.exists' => 'Template PDF yang dipilih tidak ditemukan.',
                'data_template_id.exists' => 'Data Template yang dipilih tidak ditemukan.',
                'data_template_row_id.exists' => 'Baris jadwal yang dipilih tidak ditemukan.',
                'status.in' => 'Status dokumen harus Draft atau Final.',
                'fields.required' => 'Tidak ada field AcroForm yang termuat dari template.',
                'fields.min' => 'Template PDF harus memiliki minimal 1 field AcroForm.',
            ],
        );

        if ($validator->fails()) {
            return [
                'ok' => false,
                'message' => $validator->errors()->first(),
            ];
        }

        $service = app(CustomTemplateService::class);
        $saved = $service->persist($payload, $existing, auth()->id());

        if ($existing === null) {
            Notification::make()
                ->title('Custom Template berhasil disimpan.')
                ->success()
                ->send();

            $this->redirect(
                CustomTemplateResource::getUrl('edit', ['record' => $saved]),
                navigate: false,
            );

            return [
                'ok' => true,
                'id' => $saved->id,
            ];
        }

        $hydrated = $service->hydrateFieldsForClient($saved);

        Notification::make()
            ->title('Perubahan Custom Template berhasil disimpan.')
            ->success()
            ->send();

        return [
            'ok' => true,
            'message' => 'Perubahan berhasil disimpan ke database.',
            'status' => $saved->status,
            'fields' => $hydrated,
        ];
    }
}
