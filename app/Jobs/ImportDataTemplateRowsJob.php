<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use App\Services\DataTemplateImporter;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ImportDataTemplateRowsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 120;
    public int $backoff = 10;

    public function __construct(
        public string $modelClass,
        public int|string $recordId,
        public string $storedPath,
        public string $ext,
        public ?string $sheetName,
        public string $mode,
        public array $colIndexMap,
        public int|string|null $userId = null,
        public string $disk = "local",
    ) {}

    public function handle(DataTemplateImporter $importer): void
    {
        $record = $this->resolveRecord();

        if (!$record) {
            $this->deleteStoredFile();

            return;
        }

        $storage = Storage::disk($this->disk);
        if (!$storage->exists($this->storedPath)) {
            $this->notifyUser(
                "danger",
                "Impor gagal",
                "File unggahan sementara tidak ditemukan di server.",
            );

            return;
        }

        $result = $importer->importFromPath(
            $record,
            $storage->path($this->storedPath),
            $this->ext,
            $this->sheetName,
            $this->mode,
            $this->colIndexMap,
        );

        $this->deleteStoredFile();

        if (!($result["ok"] ?? false)) {
            $this->notifyUser(
                "danger",
                "Impor gagal",
                (string) ($result["message"] ??
                    "Tidak ada data yang disimpan."),
            );

            return;
        }

        $created = (int) ($result["created"] ?? 0);
        $skipped = (int) ($result["skipped"] ?? 0);
        $title =
            $this->mode === "replace"
                ? "Data berhasil diganti"
                : "Data berhasil diimpor";
        $body =
            $this->mode === "replace"
                ? "{$created} baris tersimpan."
                : "{$created} baris ditambahkan.";

        if ($skipped > 0) {
            $body .= " {$skipped} baris kosong dilewati.";
        }

        $this->notifyUser("success", $title, $body);
    }

    public function failed(?\Throwable $exception): void
    {
        $this->deleteStoredFile();
        $this->notifyUser(
            "danger",
            "Impor gagal diproses",
            "Terjadi kesalahan saat memproses file di latar belakang.",
        );
    }

    private function resolveRecord(): ?Model
    {
        if (!is_subclass_of($this->modelClass, Model::class)) {
            return null;
        }

        return $this->modelClass::query()->find($this->recordId);
    }

    private function deleteStoredFile(): void
    {
        if ($this->storedPath === "") {
            return;
        }

        try {
            Storage::disk($this->disk)->delete($this->storedPath);
        } catch (\Throwable) {
        }
    }

    private function notifyUser(
        string $status,
        string $title,
        string $body,
    ): void {
        if ($this->userId === null || !Schema::hasTable("notifications")) {
            return;
        }

        $user = User::query()->find($this->userId);
        if (!$user) {
            return;
        }

        $notification = Notification::make()->title($title)->body($body);

        if ($status === "success") {
            $notification->success();
        } else {
            $notification->danger();
        }

        $notification->sendToDatabase($user);
    }
}
