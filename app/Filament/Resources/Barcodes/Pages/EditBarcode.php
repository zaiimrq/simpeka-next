<?php

namespace App\Filament\Resources\Barcodes\Pages;

use App\Filament\Resources\Barcodes\BarcodeResource;
use App\Filament\Resources\Barcodes\Pages\Concerns\HandlesBarcodeWorkspace;
use App\Models\Barcode;
use App\Models\CustomTemplateField;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;

class EditBarcode extends EditRecord
{
    use HandlesBarcodeWorkspace;

    protected static string $resource = BarcodeResource::class;

    protected string $view = 'filament.resources.barcodes.pages.manage-barcode';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (
                    Barcode $record,
                    DeleteAction $action,
                ): void {
                    if (
                        CustomTemplateField::query()
                            ->where('barcode_id', $record->id)
                            ->exists()
                    ) {
                        Notification::make()
                            ->title('Barcode tidak dapat dihapus')
                            ->body(
                                'Barcode ini masih digunakan oleh dokumen Custom Template.',
                            )
                            ->warning()
                            ->send();

                        $action->halt();
                    }
                })
                ->after(function (Barcode $record): void {
                    if (filled($record->image_path)) {
                        Storage::disk('public')->delete($record->image_path);
                    }
                }),
        ];
    }

    public function getWorkspaceConfig(): array
    {
        /** @var Barcode $record */
        $record = $this->getRecord();

        return $this->buildBarcodeWorkspaceConfig($record);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveRecord(array $payload): array
    {
        /** @var Barcode $record */
        $record = $this->getRecord();

        return $this->persistBarcodePayload($payload, $record);
    }
}
