<?php

namespace App\Filament\Resources\CustomTemplates\Pages;

use App\Filament\Resources\CustomTemplates\CustomTemplateResource;
use App\Filament\Resources\CustomTemplates\Pages\Concerns\HandlesCustomTemplateWorkspace;
use App\Models\CustomTemplate;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomTemplate extends EditRecord
{
    use HandlesCustomTemplateWorkspace;

    protected static string $resource = CustomTemplateResource::class;

    protected string $view = 'filament.resources.custom-templates.pages.manage-custom-template';

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    public function getWorkspaceConfig(): array
    {
        /** @var CustomTemplate $record */
        $record = $this->getRecord();

        return $this->buildWorkspaceConfig($record);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveRecord(array $payload): array
    {
        /** @var CustomTemplate $record */
        $record = $this->getRecord();

        return $this->persistWorkspacePayload($payload, $record);
    }
}
