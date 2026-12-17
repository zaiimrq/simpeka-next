<?php

namespace App\Filament\Resources\DataTemplates\Pages\Concerns;

use App\Filament\Concerns\HasFilamentNotifications;
use App\Filament\Resources\DataTemplates\DataTemplateResource;
use App\Models\DataTemplate;
use App\Models\DataTemplateRow;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait HandlesDataTemplateWorkspace
{
    use HasFilamentNotifications;

    /**
     * @return array<string, mixed>
     */
    public function buildDataTemplateWorkspaceConfig(
        ?DataTemplate $record = null,
    ): array {
        $rows = [];
        if ($record) {
            $rows = $record
                ->rows()
                ->get()
                ->map(
                    fn (
                        DataTemplateRow $row,
                    ): array => $this->formatRowForClient($row),
                )
                ->values()
                ->all();
        }

        return [
            'isEditMode' => $record !== null,
            'listUrl' => DataTemplateResource::getUrl('index'),
            'categories' => [
                'pesawat' => 'Pesawat',
                'kapal' => 'Kapal',
                'kereta' => 'Kereta',
                'bus' => 'Bus / Travel',
                'lainnya' => 'Lainnya',
            ],
            'columnTypes' => [
                'string' => 'Teks',
                'integer' => 'Angka',
                'time' => 'Jam',
                'date' => 'Tanggal',
            ],
            'initialState' => [
                'name' => (string) ($record?->name ?? ''),
                'slug' => (string) ($record?->slug ?? ''),
                'category' => (string) ($record?->category ?? 'pesawat'),
                'primary_display_key' => (string) ($record?->primary_display_key ?? ''),
                'section_title' => (string) ($record?->section_title ?? ''),
                'description' => (string) ($record?->description ?? ''),
                'is_active' => $record ? (bool) $record->is_active : true,
                'columns' => is_array($record?->columns) && $record->columns !== []
                        ? array_values($record->columns)
                        : [['key' => '', 'label' => '', 'type' => 'string']],
            ],
            'initialRows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function persistDataTemplatePayload(
        array $payload,
        ?DataTemplate $existing = null,
    ): array {
        $rawSlug = filled($payload['slug'] ?? null)
            ? Str::slug((string) $payload['slug'])
            : null;

        $validator = Validator::make(
            [
                'name' => $payload['name'] ?? '',
                'slug' => $rawSlug,
                'category' => $payload['category'] ?? 'pesawat',
                'primary_display_key' => $payload['primary_display_key'] ?? null,
                'section_title' => $payload['section_title'] ?? null,
                'description' => $payload['description'] ?? null,
                'is_active' => $payload['is_active'] ?? true,
                'columns' => $payload['columns'] ?? [],
            ],
            [
                'name' => ['required', 'string', 'max:255'],
                'slug' => [
                    'nullable',
                    'string',
                    'max:255',
                    Rule::unique('data_templates', 'slug')->ignore(
                        $existing?->id,
                    ),
                ],
                'category' => [
                    'required',
                    Rule::in(['pesawat', 'kapal', 'kereta', 'bus', 'lainnya']),
                ],
                'primary_display_key' => ['nullable', 'string', 'max:100'],
                'section_title' => ['nullable', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:2000'],
                'is_active' => ['boolean'],
                'columns' => ['required', 'array', 'min:1'],
                'columns.*.key' => [
                    'required',
                    'string',
                    'regex:/^[a-z0-9_]+$/',
                ],
                'columns.*.label' => ['required', 'string', 'max:150'],
                'columns.*.type' => [
                    'required',
                    Rule::in(['string', 'integer', 'time', 'date']),
                ],
            ],
            [
                'name.required' => 'Nama Data Template wajib diisi.',
                'slug.unique' => 'Slug sudah digunakan Data Template lain.',
                'columns.required' => 'Minimal harus ada 1 kolom definisi.',
                'columns.min' => 'Minimal harus ada 1 kolom definisi.',
                'columns.*.key.required' => 'Setiap kolom wajib memiliki key.',
                'columns.*.key.regex' => 'Key kolom hanya boleh memakai huruf kecil, angka, dan underscore (snake_case).',
                'columns.*.label.required' => 'Setiap kolom wajib memiliki label tampilan.',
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

        $cleanColumns = collect($payload['columns'])
            ->map(
                fn (array $col): array => [
                    'key' => trim((string) $col['key']),
                    'label' => trim((string) $col['label']),
                    'type' => (string) $col['type'],
                ],
            )
            ->values()
            ->all();

        $keys = array_column($cleanColumns, 'key');
        if (count($keys) !== count(array_unique($keys))) {
            $message =
                'Terdapat key kolom ganda. Setiap kolom harus memiliki key unik.';
            $this->sendFilamentNotification(
                'danger',
                'Validasi kolom gagal',
                $message,
            );

            return [
                'ok' => false,
                'message' => $message,
            ];
        }

        $attributes = [
            'name' => trim((string) $payload['name']),
            'slug' => $rawSlug,
            'category' => (string) $payload['category'],
            'primary_display_key' => filled(
                $payload['primary_display_key'] ?? null,
            )
                ? trim((string) $payload['primary_display_key'])
                : null,
            'section_title' => filled($payload['section_title'] ?? null)
                ? trim((string) $payload['section_title'])
                : null,
            'description' => filled($payload['description'] ?? null)
                ? trim((string) $payload['description'])
                : null,
            'is_active' => (bool) ($payload['is_active'] ?? true),
            'columns' => $cleanColumns,
        ];

        if ($existing) {
            $existing->update($attributes);
            $saved = $existing->fresh();
            $this->sendFilamentNotification(
                'success',
                'Perubahan Data Template berhasil disimpan.',
            );

            return [
                'ok' => true,
                'slug' => (string) $saved->slug,
                'columns' => $cleanColumns,
            ];
        }

        $attributes['user_id'] = auth()->id();
        $saved = DataTemplate::create($attributes);

        $this->sendFilamentNotification(
            'success',
            'Data Template berhasil dibuat.',
            'Silakan tambahkan baris jadwal pada bagian bawah halaman.',
        );
        $this->redirect(
            DataTemplateResource::getUrl('edit', ['record' => $saved]),
            navigate: false,
        );

        return [
            'ok' => true,
            'id' => $saved->id,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function persistDataTemplateRow(
        DataTemplate $owner,
        array $payload,
    ): array {
        $validator = Validator::make(
            $payload,
            [
                'id' => ['nullable', 'integer'],
                'row_label' => ['required', 'string', 'max:255'],
                'lookup_key' => ['nullable', 'string', 'max:100'],
                'sort_order' => ['integer', 'min:0'],
                'is_active' => ['boolean'],
                'data' => ['array'],
            ],
            [
                'row_label.required' => 'Label dropdown baris jadwal wajib diisi.',
            ],
        );

        if ($validator->fails()) {
            $message = $validator->errors()->first();
            $this->sendFilamentNotification(
                'danger',
                'Validasi baris gagal',
                $message,
            );

            return [
                'ok' => false,
                'message' => $message,
            ];
        }

        $cleanData = [];
        $rawData = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        foreach ($rawData as $k => $v) {
            $cleanData[(string) $k] =
                $v === null
                    ? ''
                    : (is_scalar($v)
                        ? trim((string) $v)
                        : json_encode($v, JSON_UNESCAPED_UNICODE));
        }

        $rowId = filled($payload['id'] ?? null) ? (int) $payload['id'] : null;
        $attributes = [
            'data_template_id' => $owner->id,
            'row_label' => trim((string) $payload['row_label']),
            'lookup_key' => filled($payload['lookup_key'] ?? null)
                ? trim((string) $payload['lookup_key'])
                : null,
            'sort_order' => max(0, (int) ($payload['sort_order'] ?? 0)),
            'is_active' => (bool) ($payload['is_active'] ?? true),
            'data' => $cleanData,
        ];

        if ($rowId !== null) {
            $row = $owner->rows()->whereKey($rowId)->first();
            if (! $row) {
                $this->sendFilamentNotification(
                    'danger',
                    'Baris tidak ditemukan',
                );

                return ['ok' => false];
            }

            $row->update($attributes);
            $this->sendFilamentNotification(
                'success',
                'Baris jadwal berhasil diperbarui.',
            );
        } else {
            $owner->rows()->create($attributes);
            $this->sendFilamentNotification(
                'success',
                'Baris jadwal baru berhasil ditambahkan.',
            );
        }

        return [
            'ok' => true,
            'rows' => $owner
                ->rows()
                ->get()
                ->map(
                    fn (DataTemplateRow $r): array => $this->formatRowForClient(
                        $r,
                    ),
                )
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function removeDataTemplateRow(
        DataTemplate $owner,
        int $rowId,
    ): array {
        $row = $owner->rows()->whereKey($rowId)->first();
        if (! $row) {
            $this->sendFilamentNotification(
                'warning',
                'Baris jadwal sudah tidak tersedia.',
            );

            return ['ok' => false];
        }

        $row->delete();
        $this->sendFilamentNotification(
            'success',
            'Baris jadwal berhasil dihapus.',
        );

        return [
            'ok' => true,
            'rows' => $owner
                ->rows()
                ->get()
                ->map(
                    fn (DataTemplateRow $r): array => $this->formatRowForClient(
                        $r,
                    ),
                )
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatRowForClient(DataTemplateRow $row): array
    {
        return [
            'id' => (int) $row->id,
            'row_label' => (string) $row->row_label,
            'lookup_key' => (string) ($row->lookup_key ?? ''),
            'sort_order' => (int) $row->sort_order,
            'is_active' => (bool) $row->is_active,
            'data' => is_array($row->data) ? $row->data : [],
        ];
    }
}
