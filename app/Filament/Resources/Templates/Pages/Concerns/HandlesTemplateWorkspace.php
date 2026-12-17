<?php

namespace App\Filament\Resources\Templates\Pages\Concerns;

use App\Filament\Concerns\HasFilamentNotifications;
use App\Filament\Resources\Templates\TemplateResource;
use App\Models\Template;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

trait HandlesTemplateWorkspace
{
    use HasFilamentNotifications;
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $pdfFile = null;

    /**
     * @return array<string, mixed>
     */
    public function buildTemplateWorkspaceConfig(
        ?Template $record = null,
    ): array {
        $hasFile =
            $record &&
            filled($record->file_path) &&
            Storage::disk('public')->exists($record->file_path);

        return [
            'isEditMode' => $record !== null,
            'listUrl' => TemplateResource::getUrl('index'),
            'initialState' => [
                'name' => (string) ($record?->name ?? ''),
                'description' => (string) ($record?->description ?? ''),
                'is_active' => $record ? (bool) $record->is_active : true,
                'original_filename' => (string) ($record?->original_filename ?? ''),
                'page_count' => (int) ($record?->page_count ?? 0),
                'acroform_schema' => is_array($record?->acroform_schema)
                    ? $record->acroform_schema
                    : [],
                'pdf_url' => $hasFile
                    ? route('templates.pdf', ['template' => $record->id], false)
                    : null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function persistTemplatePayload(
        array $payload,
        ?Template $existing = null,
    ): array {
        $validator = Validator::make(
            [
                'name' => $payload['name'] ?? '',
                'description' => $payload['description'] ?? null,
                'is_active' => $payload['is_active'] ?? true,
                'page_count' => $payload['page_count'] ?? 0,
                'pdfFile' => $this->pdfFile,
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:2000'],
                'is_active' => ['boolean'],
                'page_count' => ['integer', 'min:0'],
                'pdfFile' => array_filter([
                    $existing === null ? 'required' : 'nullable',
                    'file',
                    'mimes:pdf',
                    'max:10240',
                ]),
            ],
            [
                'name.required' => 'Nama Template wajib diisi.',
                'pdfFile.required' => 'File PDF template wajib diunggah.',
                'pdfFile.mimes' => 'File harus berformat PDF (.pdf).',
                'pdfFile.max' => 'Ukuran file PDF maksimal 10 MB.',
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

        $attributes = [
            'name' => trim((string) $payload['name']),
            'description' => filled($payload['description'] ?? null)
                ? trim((string) $payload['description'])
                : null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
        ];

        $hasUploadedNewFile = $this->pdfFile !== null;

        if ($hasUploadedNewFile) {
            $storedPath = $this->pdfFile->store('templates', 'public');
            $attributes['file_path'] = $storedPath;
            $attributes[
                'original_filename'
            ] = $this->pdfFile->getClientOriginalName();
        }

        if (isset($payload['page_count']) && (int) $payload['page_count'] > 0) {
            $attributes['page_count'] = (int) $payload['page_count'];
        }

        if (
            isset($payload['acroform_schema']) &&
            is_array($payload['acroform_schema'])
        ) {
            $attributes['acroform_schema'] = $this->sanitizeAcroformSchema(
                $payload['acroform_schema'],
            );
        }

        if ($existing) {
            $existing->update($attributes);
            $saved = $existing->fresh();
        } else {
            $attributes['user_id'] = auth()->id();
            $saved = Template::create($attributes);
        }

        $this->pdfFile = null;

        if ($existing === null) {
            $this->sendFilamentNotification(
                'success',
                'Template PDF berhasil disimpan.',
            );
            $this->redirect(
                TemplateResource::getUrl('edit', ['record' => $saved]),
                navigate: false,
            );

            return [
                'ok' => true,
                'id' => $saved->id,
            ];
        }

        $this->sendFilamentNotification(
            'success',
            'Perubahan Template PDF berhasil disimpan.',
        );

        return [
            'ok' => true,
            'original_filename' => (string) ($saved->original_filename ?? ''),
            'page_count' => (int) ($saved->page_count ?? 0),
            'acroform_schema' => is_array($saved->acroform_schema)
                ? $saved->acroform_schema
                : [],
            'pdf_url' => route(
                'templates.pdf',
                ['template' => $saved->id],
                false,
            ),
        ];
    }

    /**
     * @param  array<int, mixed>  $schema
     * @return array<int, array<string, mixed>>
     */
    protected function sanitizeAcroformSchema(array $schema): array
    {
        return collect($schema)
            ->filter(
                fn ($item): bool => is_array($item) &&
                    filled($item['name'] ?? null),
            )
            ->map(
                fn (array $item): array => [
                    'name' => trim((string) $item['name']),
                    'nativeKind' => ($item['nativeKind'] ?? 'PDFTextField') === 'PDFButton'
                            ? 'PDFButton'
                            : 'PDFTextField',
                    'pageNumber' => max(1, (int) ($item['pageNumber'] ?? 1)),
                    'isMultiline' => (bool) ($item['isMultiline'] ?? false),
                ],
            )
            ->values()
            ->all();
    }
}
