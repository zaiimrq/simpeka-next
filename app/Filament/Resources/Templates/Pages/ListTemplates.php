<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\TemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTemplates extends ListRecords
{
    protected static string $resource = TemplateResource::class;

    protected string $view = 'filament.pages.resource-list';

    public function getListSubtitle(): string
    {
        return 'Kelola master file PDF yang sudah berisi field AcroForm untuk digunakan di Custom Template.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Upload Template PDF')];
    }
}
