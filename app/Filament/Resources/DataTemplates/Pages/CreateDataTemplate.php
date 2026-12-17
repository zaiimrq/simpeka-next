<?php

namespace App\Filament\Resources\DataTemplates\Pages;

use App\Filament\Resources\DataTemplates\DataTemplateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDataTemplate extends CreateRecord
{
    protected static string $resource = DataTemplateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }
}
