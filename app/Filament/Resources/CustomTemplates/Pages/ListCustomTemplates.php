<?php

namespace App\Filament\Resources\CustomTemplates\Pages;

use App\Filament\Resources\CustomTemplates\CustomTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCustomTemplates extends ListRecords
{
    protected static string $resource = CustomTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat Custom Template')];
    }
}
