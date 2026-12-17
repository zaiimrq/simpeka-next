<?php

namespace App\Filament\Resources\CustomTemplates\Pages;

use App\Filament\Resources\CustomTemplates\CustomTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomTemplates extends ListRecords
{
    protected static string $resource = CustomTemplateResource::class;

    protected string $view = 'filament.pages.resource-list';

    public function getListSubtitle(): string
    {
        return 'Kelola dokumen PDF kustom. Secara default field AcroForm diisi manual hingga Data Template dipilih.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat Custom Template')];
    }
}
