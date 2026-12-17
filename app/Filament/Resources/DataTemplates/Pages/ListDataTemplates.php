<?php

namespace App\Filament\Resources\DataTemplates\Pages;

use App\Filament\Resources\DataTemplates\DataTemplateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDataTemplates extends ListRecords
{
    protected static string $resource = DataTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
