<?php

namespace App\Filament\Resources\Barcodes\Pages;

use App\Filament\Resources\Barcodes\BarcodeResource;
use App\Filament\Resources\Barcodes\Pages\Concerns\HandlesBarcodeWorkspace;
use Filament\Resources\Pages\CreateRecord;

class CreateBarcode extends CreateRecord
{
    use HandlesBarcodeWorkspace;

    protected static string $resource = BarcodeResource::class;

    protected string $view = 'filament.resources.barcodes.pages.manage-barcode';

    public function getWorkspaceConfig(): array
    {
        return $this->buildBarcodeWorkspaceConfig(null);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveRecord(array $payload): array
    {
        return $this->persistBarcodePayload($payload, null);
    }
}
