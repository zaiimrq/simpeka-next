<?php

namespace App\Filament\Resources\CustomTemplates\Pages;

use App\Filament\Resources\CustomTemplates\CustomTemplateResource;
use App\Filament\Resources\CustomTemplates\Pages\Concerns\HandlesCustomTemplateWorkspace;
use Filament\Resources\Pages\CreateRecord;

class CreateCustomTemplate extends CreateRecord
{
    use HandlesCustomTemplateWorkspace;

    protected static string $resource = CustomTemplateResource::class;

    protected string $view = 'filament.resources.custom-templates.pages.manage-custom-template';

    public function getWorkspaceConfig(): array
    {
        return $this->buildWorkspaceConfig(null);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveRecord(array $payload): array
    {
        return $this->persistWorkspacePayload($payload, null);
    }
}
