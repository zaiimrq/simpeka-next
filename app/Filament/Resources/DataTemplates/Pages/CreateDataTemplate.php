<?php

namespace App\Filament\Resources\DataTemplates\Pages;

use App\Filament\Resources\DataTemplates\DataTemplateResource;
use App\Filament\Resources\DataTemplates\Pages\Concerns\HandlesDataTemplateWorkspace;
use Filament\Resources\Pages\CreateRecord;

class CreateDataTemplate extends CreateRecord
{
    use HandlesDataTemplateWorkspace;

    protected static string $resource = DataTemplateResource::class;

    protected string $view = 'filament.resources.data-templates.pages.manage-data-template';

    public function getWorkspaceConfig(): array
    {
        return $this->buildDataTemplateWorkspaceConfig(null);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveDataset(array $payload): array
    {
        return $this->persistDataTemplatePayload($payload, null);
    }
}
