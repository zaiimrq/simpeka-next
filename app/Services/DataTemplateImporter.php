<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class DataTemplateImporter
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    public const MAX_ROWS = 2000;
    public const MAX_COLS = 200;
    public const PREVIEW_LIMIT = 5;
    public const INSERT_CHUNK = 100;

    public function readPreview(
        string $path,
        string $ext,
        ?string $requestedSheet,
    ): array {
        $reader = $this->createSpoutReader($path, $ext);
        $opened = false;
        $exceededMaxRows = false;

        try {
            $reader->open($path);
            $opened = true;

            $sheetNames = [];
            $selectedSheet = $requestedSheet;
            $targetFound = false;
            $rawHeader = null;
            $sampleRows = [];
            $totalRows = 0;
            $lastNonEmptyCol = -1;

            foreach ($reader->getSheetIterator() as $sheet) {
                $name = $ext === "csv" ? "Data" : (string) $sheet->getName();
                $sheetNames[] = $name;

                if ($selectedSheet === null || $selectedSheet === "") {
                    $selectedSheet = $name;
                }

                if ($name !== $selectedSheet) {
                    continue;
                }

                $targetFound = true;

                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->getCells();
                    if ($cells === []) {
                        continue;
                    }

                    if (count($cells) > self::MAX_COLS) {
                        $cells = array_slice($cells, 0, self::MAX_COLS);
                    }

                    $formatted = [];
                    $rowLastCol = -1;

                    foreach ($cells as $idx => $cell) {
                        $text = $this->formatCellValue(
                            $this->extractCellValue($cell),
                        );
                        if ($idx === 0 && $rawHeader === null) {
                            $text =
                                preg_replace('/^\xEF\xBB\xBF/', "", $text) ??
                                $text;
                        }
                        $formatted[$idx] = $text;
                        if ($text !== "") {
                            $rowLastCol = $idx;
                        }
                    }

                    if ($rowLastCol === -1) {
                        continue;
                    }

                    if ($rawHeader === null) {
                        $rawHeader = $formatted;
                        $lastNonEmptyCol = max($lastNonEmptyCol, $rowLastCol);
                        continue;
                    }

                    $totalRows++;
                    if ($totalRows > self::MAX_ROWS) {
                        $exceededMaxRows = true;
                        break;
                    }

                    $lastNonEmptyCol = max($lastNonEmptyCol, $rowLastCol);

                    if (count($sampleRows) < self::PREVIEW_LIMIT) {
                        $sampleRows[] = $formatted;
                    }
                }
            }
        } finally {
            if ($opened) {
                $reader->close();
            }
        }

        if (!$targetFound) {
            return [
                "ok" => false,
                "sheet_names" => $sheetNames,
                "selected_sheet" => $sheetNames[0] ?? "",
                "message" =>
                    "Sheet yang dipilih tidak ditemukan di dalam file.",
            ];
        }

        if ($exceededMaxRows) {
            return [
                "ok" => false,
                "sheet_names" => $sheetNames,
                "selected_sheet" => (string) $selectedSheet,
                "message" =>
                    "Jumlah baris melebihi batas " .
                    self::MAX_ROWS .
                    " baris sekali impor. Bagi file menjadi beberapa bagian.",
            ];
        }

        if ($rawHeader === null || $totalRows === 0) {
            return [
                "ok" => false,
                "sheet_names" => $sheetNames,
                "selected_sheet" => (string) $selectedSheet,
                "message" =>
                    "Sheet ini belum berisi baris data di bawah baris judul kolom.",
            ];
        }

        $colCount = min(self::MAX_COLS, max(1, $lastNonEmptyCol + 1));
        $headers = [];
        $seenLabels = [];

        for ($i = 0; $i < $colCount; $i++) {
            $base =
                trim((string) ($rawHeader[$i] ?? "")) ?: "Kolom " . ($i + 1);
            if (isset($seenLabels[$base])) {
                $seenLabels[$base]++;
                $headers[] = "{$base} ({$seenLabels[$base]})";
            } else {
                $seenLabels[$base] = 1;
                $headers[] = $base;
            }
        }

        $normalizedSamples = array_map(static function (array $sample) use (
            $colCount,
        ): array {
            $padded = [];
            for ($i = 0; $i < $colCount; $i++) {
                $padded[] = (string) ($sample[$i] ?? "");
            }

            return $padded;
        }, $sampleRows);

        return [
            "ok" => true,
            "sheet_names" => $sheetNames,
            "selected_sheet" => (string) $selectedSheet,
            "headers" => $headers,
            "total_rows" => $totalRows,
            "sample_rows" => $normalizedSamples,
        ];
    }

    public function extractAllowedKeys(Model $record): array
    {
        return collect($record->columns ?? [])
            ->filter(
                static fn(mixed $col): bool => is_array($col) &&
                    trim((string) ($col["key"] ?? "")) !== "",
            )
            ->map(static fn(array $col): string => trim((string) $col["key"]))
            ->unique()
            ->values()
            ->all();
    }

    public function resolveColumnIndexMap(
        array $allowedKeys,
        array $rawColMap,
    ): array {
        $colIndexMap = [];

        foreach ($allowedKeys as $colKey) {
            $idx = $this->parseColumnIndex($rawColMap[$colKey] ?? null);
            if ($idx !== null) {
                $colIndexMap[$colKey] = $idx;
            }
        }

        return $colIndexMap;
    }

    public function importFromPath(
        Model $record,
        string $path,
        string $ext,
        ?string $sheetName,
        string $mode,
        array $colIndexMap,
    ): array {
        $allowedKeys = $this->extractAllowedKeys($record);
        $validMap = [];

        foreach ($allowedKeys as $colKey) {
            if (
                isset($colIndexMap[$colKey]) &&
                is_int($colIndexMap[$colKey]) &&
                $colIndexMap[$colKey] >= 0
            ) {
                $validMap[$colKey] = $colIndexMap[$colKey];
            }
        }

        if ($validMap === []) {
            return [
                "ok" => false,
                "message" =>
                    "Pilih minimal satu kolom yang dicocokkan sebelum mengimpor data.",
            ];
        }

        $rowsFromFile = $this->readSpreadsheetRows(
            $path,
            $ext,
            $sheetName,
            array_values(array_unique(array_values($validMap))),
        );

        if ($rowsFromFile === null) {
            return [
                "ok" => false,
                "message" =>
                    "Sheet yang dipilih tidak ditemukan di dalam file.",
            ];
        }

        if (count($rowsFromFile) > self::MAX_ROWS) {
            return [
                "ok" => false,
                "message" =>
                    "Jumlah baris melebihi batas " .
                    self::MAX_ROWS .
                    " baris sekali impor. Bagi file menjadi beberapa bagian.",
            ];
        }

        $primaryKey = trim((string) ($record->primary_display_key ?? ""));
        $prepared = [];
        $skipped = 0;

        foreach ($rowsFromFile as $rawRow) {
            $fullData = [];
            $hasAnyValue = false;

            foreach ($allowedKeys as $colKey) {
                $val = isset($validMap[$colKey])
                    ? trim((string) ($rawRow[$validMap[$colKey]] ?? ""))
                    : "";
                $fullData[$colKey] = $val;
                if ($val !== "") {
                    $hasAnyValue = true;
                }
            }

            if (!$hasAnyValue) {
                $skipped++;
                continue;
            }

            $prepared[] = [
                "row_label" => mb_substr(
                    $this->buildAutoRowLabel(
                        $fullData,
                        $allowedKeys,
                        $primaryKey,
                    ),
                    0,
                    255,
                ),
                "data_json" => json_encode(
                    $fullData,
                    JSON_UNESCAPED_UNICODE |
                        JSON_UNESCAPED_SLASHES |
                        JSON_THROW_ON_ERROR,
                ),
            ];
        }

        if ($prepared === []) {
            return [
                "ok" => false,
                "message" =>
                    "Tidak ada baris valid yang siap diimpor. Pilih minimal satu kolom yang berisi data.",
            ];
        }

        $createdCount = count($prepared);
        $cleanMode = $mode === "replace" ? "replace" : "append";

        DB::transaction(function () use ($record, $cleanMode, $prepared): void {
            $relation = $record->rows();
            $related = $relation->getRelated();
            $table = $related->getTable();
            $foreignKey = $relation->getForeignKeyName();
            $parentKey = $record->getAttribute($relation->getLocalKeyName());
            $usesTimestamps = $related->usesTimestamps();
            $now = now();

            if ($cleanMode === "replace") {
                $relation->delete();
                $nextOrder = 1;
            } else {
                $nextOrder = ((int) $relation->max("sort_order")) + 1;
            }

            foreach (array_chunk($prepared, self::INSERT_CHUNK) as $chunk) {
                $batch = [];

                foreach ($chunk as $item) {
                    $rowPayload = [
                        $foreignKey => $parentKey,
                        "row_label" => $item["row_label"],
                        "lookup_key" => null,
                        "sort_order" => $nextOrder++,
                        "is_active" => true,
                        "data" => $item["data_json"],
                    ];

                    if ($usesTimestamps) {
                        $rowPayload["created_at"] = $now;
                        $rowPayload["updated_at"] = $now;
                    }

                    $batch[] = $rowPayload;
                }

                DB::table($table)->insert($batch);
            }
        });

        return [
            "ok" => true,
            "created" => $createdCount,
            "skipped" => $skipped,
            "mode" => $cleanMode,
        ];
    }

    private function readSpreadsheetRows(
        string $path,
        string $ext,
        ?string $requestedSheet,
        array $neededIndices,
    ): ?array {
        $reader = $this->createSpoutReader($path, $ext);
        $opened = false;

        try {
            $reader->open($path);
            $opened = true;

            $selectedSheet = $requestedSheet;
            $targetFound = false;
            $headerSeen = false;
            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                $name = $ext === "csv" ? "Data" : (string) $sheet->getName();

                if ($selectedSheet === null || $selectedSheet === "") {
                    $selectedSheet = $name;
                }

                if ($name !== $selectedSheet) {
                    continue;
                }

                $targetFound = true;

                foreach ($sheet->getRowIterator() as $row) {
                    $cells = $row->getCells();
                    if ($cells === []) {
                        continue;
                    }

                    if (!$headerSeen) {
                        foreach ($cells as $cell) {
                            if (
                                $this->formatCellValue(
                                    $this->extractCellValue($cell),
                                ) !== ""
                            ) {
                                $headerSeen = true;
                                break;
                            }
                        }
                        continue;
                    }

                    $formatted = [];
                    $hasData = false;

                    foreach ($neededIndices as $idx) {
                        if (!isset($cells[$idx])) {
                            $formatted[$idx] = "";
                            continue;
                        }

                        $text = $this->formatCellValue(
                            $this->extractCellValue($cells[$idx]),
                        );
                        $formatted[$idx] = $text;
                        if ($text !== "") {
                            $hasData = true;
                        }
                    }

                    if ($hasData) {
                        $rows[] = $formatted;
                    }
                }

                break;
            }
        } finally {
            if ($opened) {
                $reader->close();
            }
        }

        return $targetFound ? $rows : null;
    }

    private function createSpoutReader(
        string $path,
        string $ext,
    ): CsvReader|XlsxReader {
        if ($ext === "csv") {
            $options = new CsvOptions();
            $options->FIELD_DELIMITER = $this->detectCsvDelimiter($path);
            $options->FIELD_ENCLOSURE = '"';
            $options->ENCODING = $this->detectCsvEncoding($path);

            return new CsvReader($options);
        }

        return new XlsxReader();
    }

    private function detectCsvDelimiter(string $path): string
    {
        $handle = @fopen($path, "rb");
        if ($handle === false) {
            return ",";
        }

        $firstLine = "";
        while (($line = fgets($handle)) !== false) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', "", $line) ?? $line;
            if (trim($clean) !== "") {
                $firstLine = $clean;
                break;
            }
        }
        fclose($handle);

        if ($firstLine === "") {
            return ",";
        }

        $counts = ["," => 0, ";" => 0, "\t" => 0];
        $inQuotes = false;
        $len = strlen($firstLine);

        for ($i = 0; $i < $len; $i++) {
            $ch = $firstLine[$i];
            if ($ch === '"') {
                $inQuotes = !$inQuotes;
            } elseif (!$inQuotes && isset($counts[$ch])) {
                $counts[$ch]++;
            }
        }

        if ($counts[";"] > $counts[","] && $counts[";"] >= $counts["\t"]) {
            return ";";
        }

        if ($counts["\t"] > $counts[","] && $counts["\t"] > $counts[";"]) {
            return "\t";
        }

        return ",";
    }

    private function detectCsvEncoding(string $path): string
    {
        $sample = @file_get_contents($path, false, null, 0, 65536);
        if (!is_string($sample) || $sample === "") {
            return "UTF-8";
        }

        $sample = preg_replace('/^\xEF\xBB\xBF/', "", $sample) ?? $sample;
        $sample =
            preg_replace(
                '/[\xC2-\xDF]$|[\xE0-\xEF][\x80-\xBF]?$|[\xF0-\xF4][\x80-\xBF]{0,2}$/',
                "",
                $sample,
            ) ?? $sample;

        return mb_check_encoding($sample, "UTF-8") ? "UTF-8" : "Windows-1252";
    }

    private function extractCellValue(Cell $cell): mixed
    {
        if ($cell instanceof FormulaCell) {
            return $cell->getComputedValue();
        }

        return $cell->getValue();
    }

    private function formatCellValue(mixed $value): string
    {
        if ($value === null) {
            return "";
        }

        if (is_bool($value)) {
            return $value ? "true" : "false";
        }

        if ($value instanceof \DateTimeInterface) {
            $datePart = $value->format("Y-m-d");
            $timePart = $value->format("H:i:s");

            if (
                in_array(
                    $datePart,
                    ["1899-12-30", "1899-12-31", "1900-01-01"],
                    true,
                )
            ) {
                return $value->format("s") === "00"
                    ? $value->format("H:i")
                    : $value->format("H:i:s");
            }

            if ($timePart === "00:00:00") {
                return $datePart;
            }

            return $value->format("s") === "00"
                ? $value->format("Y-m-d H:i")
                : $value->format("Y-m-d H:i:s");
        }

        if ($value instanceof \DateInterval) {
            $hours = $value->d * 24 + $value->h;

            return $value->s > 0
                ? sprintf("%02d:%02d:%02d", $hours, $value->i, $value->s)
                : sprintf("%02d:%02d", $hours, $value->i);
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            if (
                is_finite($value) &&
                abs($value) < 1e15 &&
                floor($value) == $value
            ) {
                return sprintf("%.0f", $value);
            }

            return rtrim(rtrim(sprintf("%.10F", $value), "0"), ".");
        }

        return trim((string) $value);
    }

    private function buildAutoRowLabel(
        array $data,
        array $allowedKeys,
        string $primaryKey,
    ): string {
        $parts = [];

        if ($primaryKey !== "" && ($data[$primaryKey] ?? "") !== "") {
            $parts[] = $data[$primaryKey];
        }

        foreach ($allowedKeys as $colKey) {
            if ($colKey === "no" || $colKey === $primaryKey) {
                continue;
            }

            $val = $data[$colKey] ?? "";
            if ($val !== "" && count($parts) < 3) {
                $parts[] = $val;
            }
        }

        if ($parts !== []) {
            return implode(" | ", $parts);
        }

        foreach ($data as $val) {
            if ($val !== "") {
                return $val;
            }
        }

        return "Data";
    }

    private function parseColumnIndex(mixed $value): ?int
    {
        if ($value === null || $value === "") {
            return null;
        }

        $str = trim((string) $value);

        return ctype_digit($str) ? (int) $str : null;
    }
}
