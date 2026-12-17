<?php

namespace App\Filament\Resources\Barcodes\Pages;

use App\Filament\Resources\Barcodes\BarcodeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBarcodes extends ListRecords
{
    protected static string $resource = BarcodeResource::class;

    protected string $view = 'filament.pages.resource-list';

    public function getListSubtitle(): string
    {
        return 'Kelola barcode 1D/2D dan QR Code PNG untuk disisipkan ke field Gambar pada Custom Template.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat Barcode')];
    }
}
