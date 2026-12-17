<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\Pages\Concerns\HandlesTemplateWorkspace;
use App\Filament\Resources\Templates\TemplateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTemplate extends CreateRecord
{
    use HandlesTemplateWorkspace;

    protected static string $resource = TemplateResource::class;

    protected string $view = 'filament.resources.templates.pages.manage-template';

    public function getWorkspaceConfig(): array
    {
        return $this->buildTemplateWorkspaceConfig(null);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveTemplate(array $payload): array
    {
        return $this->persistTemplatePayload($payload, null);
    }
}
