<?php

namespace App\Filament\Resources\DataTemplates\Pages;

use App\Filament\Resources\DataTemplates\DataTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDataTemplates extends ListRecords
{
    protected static string $resource = DataTemplateResource::class;

    protected string $view = 'filament.pages.resource-list';

    public function getListSubtitle(): string
    {
        return 'Kelola dataset dinamis (pesawat, kapal, kereta, dan lainnya) untuk auto-fill field AcroForm di Custom Template.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat Data Template')];
    }
}
