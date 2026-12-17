<?php

namespace App\Services;

use App\Models\DataTemplate;
use App\Models\DataTemplateRow;

class AcroFormMatcherService
{
    /**
     * Normalisasi string untuk perbandingan antara nama field AcroForm dan kolom DataTemplate.
     * Contoh: "Jam Berangkat (WIT)" -> "jam_berangkat_wit"
     */
    public function normalize(string $value): string
    {
        $normalized = mb_strtolower(trim($value), 'UTF-8');
        $normalized = preg_replace('/[^a-z0-9]+/u', '_', $normalized) ?? '';

        return trim($normalized, '_');
    }

    /**
     * Membangun peta pencocokan [normalized_key => ['column_key' => ..., 'label' => ..., 'value' => ...]].
     *
     * @return array<string, array{column_key: string, label: string, value: string}>
     */
    public function buildLookupMap(
        ?DataTemplate $dataTemplate,
        ?DataTemplateRow $row,
    ): array {
        if (! $row) {
            return [];
        }

        $rowData = is_array($row->data) ? $row->data : [];
        $columns = is_array($dataTemplate?->columns)
            ? $dataTemplate->columns
            : [];
        $map = [];

        foreach ($columns as $col) {
            if (! is_array($col) || empty($col['key'])) {
                continue;
            }

            $key = (string) $col['key'];
            $label = (string) ($col['label'] ?? $key);
            $value = array_key_exists($key, $rowData)
                ? $this->stringifyValue($rowData[$key])
                : '';

            $entry = [
                'column_key' => $key,
                'label' => $label,
                'value' => $value,
            ];

            $normalizedKey = $this->normalize($key);
            $normalizedLabel = $this->normalize($label);

            if ($normalizedKey !== '') {
                $map[$normalizedKey] = $entry;
            }

            if ($normalizedLabel !== '' && ! isset($map[$normalizedLabel])) {
                $map[$normalizedLabel] = $entry;
            }
        }

        // Sertakan key tambahan di row->data yang mungkin belum terdaftar di columns
        foreach ($rowData as $key => $rawValue) {
            $normalizedKey = $this->normalize((string) $key);

            if ($normalizedKey !== '' && ! isset($map[$normalizedKey])) {
                $map[$normalizedKey] = [
                    'column_key' => (string) $key,
                    'label' => (string) $key,
                    'value' => $this->stringifyValue($rawValue),
                ];
            }
        }

        return $map;
    }

    /**
     * Mencocokkan satu nama field AcroForm dengan lookup map.
     *
     * @param  array<string, array{column_key: string, label: string, value: string}>  $lookupMap
     * @return array{column_key: string, label: string, value: string}|null
     */
    public function matchField(string $fieldName, array $lookupMap): ?array
    {
        $normalizedField = $this->normalize($fieldName);

        if ($normalizedField === '') {
            return null;
        }

        return $lookupMap[$normalizedField] ?? null;
    }

    /**
     * Mengisi otomatis array field AcroForm dari DataTemplateRow.
     * Field yang tidak cocok dibiarkan kosong dengan value_source = 'manual'.
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    public function applyRowToFields(
        array $fields,
        ?DataTemplate $dataTemplate,
        ?DataTemplateRow $row,
        bool $overwriteManual = false,
    ): array {
        $lookupMap = $this->buildLookupMap($dataTemplate, $row);

        return array_map(function (array $field) use (
            $lookupMap,
            $overwriteManual,
        ): array {
            $mode = ($field['mode'] ?? 'text') === 'image' ? 'image' : 'text';

            if ($mode !== 'text') {
                return $field;
            }

            $currentSource =
                (string) ($field['valueSource'] ??
                    ($field['value_source'] ?? 'manual'));
            $currentText =
                (string) ($field['textValue'] ?? ($field['text_value'] ?? ''));

            // Hormati nilai yang sudah diubah manual kecuali diminta overwrite
            if (
                ! $overwriteManual &&
                $currentSource === 'manual' &&
                $currentText !== ''
            ) {
                return $field;
            }

            $match = $this->matchField(
                (string) ($field['name'] ?? ($field['field_name'] ?? '')),
                $lookupMap,
            );

            if ($match !== null && $match['value'] !== '') {
                $field['textValue'] = $match['value'];
                $field['matchedColumnKey'] = $match['column_key'];
                $field['valueSource'] = 'auto';
            } else {
                $field['textValue'] = '';
                $field['matchedColumnKey'] = $match['column_key'] ?? null;
                $field['valueSource'] = 'manual';
            }

            return $field;
        }, $fields);
    }

    protected function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        if (is_scalar($value)) {
            return trim((string) $value);
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE) ?: '';
    }
}
