<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Jobs\ImportDataTemplateRowsJob;
use App\Services\DataTemplateImporter;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

use function Illuminate\Support\defer;

trait HandlesDataTemplateImport
{
    use WithFileUploads;

    public $importFile = null;

    public function parseImportFile(?string $sheetName = null): array
    {
        if (!$this->importFile) {
            return [
                "ok" => false,
                "message" => "File belum terunggah. Pilih file kembali.",
            ];
        }

        $ext = strtolower(
            (string) $this->importFile->getClientOriginalExtension(),
        );
        $fileName = (string) $this->importFile->getClientOriginalName();

        if ($ext === "xls") {
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" =>
                    "Format .xls lama tidak didukung OpenSpout. Buka file di Excel lalu simpan sebagai .xlsx atau .csv.",
            ];
        }

        if (!in_array($ext, ["xlsx", "csv"], true)) {
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" =>
                    "Format file tidak didukung. Gunakan file .xlsx atau .csv.",
            ];
        }

        $size = (int) ($this->importFile->getSize() ?? 0);
        if ($size > DataTemplateImporter::MAX_BYTES) {
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" =>
                    "Ukuran file melebihi batas 5 MB. Perkecil file atau simpan ulang sebagai CSV.",
            ];
        }

        $path = $this->resolveImportFilePath();
        if ($path === null) {
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" =>
                    "File sementara tidak ditemukan di server. Unggah ulang file Anda.",
            ];
        }

        try {
            $parsed = app(DataTemplateImporter::class)->readPreview(
                $path,
                $ext,
                $sheetName,
            );
        } catch (\Throwable $e) {
            report($e);
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" =>
                    "File gagal dibaca. Pastikan file tidak rusak dan tidak dikunci password.",
            ];
        }

        if (!($parsed["ok"] ?? false)) {
            $sheetCount = count($parsed["sheet_names"] ?? []);
            if ($sheetCount <= 1) {
                $this->deferImportFileCleanup();

                return $parsed;
            }

            return [
                "ok" => false,
                "file_name" => $fileName,
                "sheet_names" => $parsed["sheet_names"],
                "selected_sheet" => $parsed["selected_sheet"] ?? "",
                "message" =>
                    $parsed["message"] ??
                    "Sheet tidak memiliki data yang bisa dibaca.",
            ];
        }

        return [
            "ok" => true,
            "file_name" => $fileName,
            "sheet_names" => $parsed["sheet_names"],
            "selected_sheet" => $parsed["selected_sheet"],
            "headers" => $parsed["headers"],
            "total_rows" => $parsed["total_rows"],
            "sample_rows" => $parsed["sample_rows"],
        ];
    }

    public function commitImport(array $payload): array
    {
        if (!$this->importFile) {
            return [
                "ok" => false,
                "message" =>
                    "Sesi unggah berakhir atau file tidak ditemukan. Pilih ulang file Anda.",
            ];
        }

        $ext = strtolower(
            (string) $this->importFile->getClientOriginalExtension(),
        );
        if (!in_array($ext, ["xlsx", "csv"], true)) {
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" =>
                    "Format file tidak didukung. Gunakan file .xlsx atau .csv.",
            ];
        }

        $size = (int) ($this->importFile->getSize() ?? 0);
        if ($size > DataTemplateImporter::MAX_BYTES) {
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" => "Ukuran file melebihi batas 5 MB.",
            ];
        }

        $mode =
            ($payload["mode"] ?? "append") === "replace" ? "replace" : "append";
        $sheetName =
            isset($payload["sheet_name"]) && is_string($payload["sheet_name"])
                ? $payload["sheet_name"]
                : null;
        $mapping = is_array($payload["mapping"] ?? null)
            ? $payload["mapping"]
            : [];
        $rawColMap = is_array($mapping["columns"] ?? null)
            ? $mapping["columns"]
            : [];
        $useQueue = (bool) ($payload["use_queue"] ?? false);

        $importer = app(DataTemplateImporter::class);
        $allowedKeys = $importer->extractAllowedKeys($this->record);
        $colIndexMap = $importer->resolveColumnIndexMap(
            $allowedKeys,
            $rawColMap,
        );

        if ($colIndexMap === []) {
            return [
                "ok" => false,
                "message" =>
                    "Pilih minimal satu kolom yang dicocokkan sebelum mengimpor data.",
            ];
        }

        if ($useQueue && config("queue.default") !== "sync") {
            return $this->dispatchQueuedImport(
                $ext,
                $sheetName,
                $mode,
                $colIndexMap,
            );
        }

        $path = $this->resolveImportFilePath();
        if ($path === null) {
            $this->deferImportFileCleanup();

            return [
                "ok" => false,
                "message" =>
                    "File sementara tidak ditemukan di server. Unggah ulang file Anda.",
            ];
        }

        try {
            $result = $importer->importFromPath(
                $this->record,
                $path,
                $ext,
                $sheetName,
                $mode,
                $colIndexMap,
            );
        } catch (\Throwable $e) {
            report($e);

            return [
                "ok" => false,
                "message" =>
                    "Gagal menyimpan data impor ke database. Tidak ada perubahan yang diterapkan.",
            ];
        }

        if (!($result["ok"] ?? false)) {
            return $result;
        }

        $this->deferImportFileCleanup();

        $createdCount = (int) ($result["created"] ?? 0);
        $skipped = (int) ($result["skipped"] ?? 0);

        $title =
            $mode === "replace"
                ? "Data berhasil diganti"
                : "Data berhasil diimpor";
        $body =
            $mode === "replace"
                ? "{$createdCount} baris tersimpan."
                : "{$createdCount} baris ditambahkan.";

        if ($skipped > 0) {
            $body .= " {$skipped} baris kosong dilewati.";
        }

        Notification::make()->success()->title($title)->body($body)->send();

        return [
            "ok" => true,
            "queued" => false,
            "rows" => $this->formatRows(),
            "created" => $createdCount,
            "skipped" => $skipped,
        ];
    }

    public function cancelImport(): void
    {
        $this->deferImportFileCleanup();
    }

    public function downloadSampleXlsx(
        array $customHeaders = [],
        ?string $customName = null,
    ): ?StreamedResponse {
        if ($customHeaders !== []) {
            $headers = collect($customHeaders)
                ->filter(static fn(mixed $item): bool => is_scalar($item))
                ->map(
                    static fn(mixed $item): string => mb_substr(
                        trim((string) $item),
                        0,
                        120,
                    ),
                )
                ->filter()
                ->unique()
                ->take(DataTemplateImporter::MAX_COLS)
                ->values()
                ->all();
        } else {
            $headers = collect($this->record->columns ?? [])
                ->map(
                    static fn(mixed $col): string => is_array($col)
                        ? trim((string) ($col["label"] ?? ($col["key"] ?? "")))
                        : "",
                )
                ->filter()
                ->values()
                ->all();
        }

        if ($headers === []) {
            Notification::make()
                ->warning()
                ->title("Kolom belum tersedia")
                ->body(
                    "Tambahkan minimal satu kolom terlebih dahulu sebelum mengunduh contoh file.",
                )
                ->send();

            return null;
        }

        $nameSource = trim((string) ($customName ?: $this->record->name ?? ""));
        $filename = "contoh-" . (Str::slug($nameSource) ?: "data") . ".xlsx";
        $tmpBase = tempnam(sys_get_temp_dir(), "simpeka_tpl_");

        if ($tmpBase === false) {
            Notification::make()
                ->danger()
                ->title("Gagal membuat file contoh")
                ->body("Direktori sementara server tidak dapat ditulis.")
                ->send();

            return null;
        }

        $tmpXlsx = $tmpBase . ".xlsx";
        @unlink($tmpBase);

        $writer = new XlsxWriter();
        $opened = false;

        try {
            $writer->openToFile($tmpXlsx);
            $opened = true;
            $writer->addRow(Row::fromValues($headers));
            $writer->close();
            $opened = false;
        } catch (\Throwable $e) {
            if ($opened) {
                try {
                    $writer->close();
                } catch (\Throwable) {
                }
            }
            @unlink($tmpXlsx);
            report($e);

            Notification::make()
                ->danger()
                ->title("Gagal membuat file contoh")
                ->body(
                    "Coba beberapa saat lagi atau periksa izin direktori sementara.",
                )
                ->send();

            return null;
        }

        return response()->streamDownload(
            static function () use ($tmpXlsx): void {
                try {
                    if (is_file($tmpXlsx)) {
                        readfile($tmpXlsx);
                    }
                } finally {
                    @unlink($tmpXlsx);
                }
            },
            $filename,
            [
                "Content-Type" =>
                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            ],
        );
    }

    private function dispatchQueuedImport(
        string $ext,
        ?string $sheetName,
        string $mode,
        array $colIndexMap,
    ): array {
        $disk = "local";
        $storedName = Str::uuid()->toString() . "." . $ext;
        $storedPath = Storage::disk($disk)->putFileAs(
            "imports/data-templates",
            $this->importFile,
            $storedName,
        );

        if (!is_string($storedPath) || $storedPath === "") {
            return [
                "ok" => false,
                "message" =>
                    "Gagal menyimpan file unggahan untuk diproses di latar belakang.",
            ];
        }

        ImportDataTemplateRowsJob::dispatch(
            $this->record::class,
            $this->record->getKey(),
            $storedPath,
            $ext,
            $sheetName,
            $mode,
            $colIndexMap,
            auth()->id(),
            $disk,
        )->afterCommit();

        $this->deferImportFileCleanup();

        $message =
            "File sedang diproses di latar belakang. Muat ulang daftar beberapa saat lagi setelah selesai.";

        Notification::make()
            ->info()
            ->title("Impor masuk antrean")
            ->body($message)
            ->send();

        return [
            "ok" => true,
            "queued" => true,
            "message" => $message,
        ];
    }

    private function resolveImportFilePath(): ?string
    {
        if (!$this->importFile) {
            return null;
        }

        $path = $this->importFile->getRealPath();

        return is_string($path) && $path !== "" && is_file($path)
            ? $path
            : null;
    }

    private function deferImportFileCleanup(): void
    {
        if (!$this->importFile) {
            return;
        }

        $file = $this->importFile;
        $this->importFile = null;

        defer(static function () use ($file): void {
            try {
                $file->delete();
            } catch (\Throwable) {
            }
        })->always();
    }
}
