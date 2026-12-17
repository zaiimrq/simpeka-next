<?php

namespace App\Filament\Resources\DataTemplates\Pages;

use App\Filament\Resources\DataTemplates\DataTemplateResource;
use App\Filament\Resources\DataTemplates\Pages\Concerns\HandlesDataTemplateWorkspace;
use App\Models\DataTemplate;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDataTemplate extends EditRecord
{
    use HandlesDataTemplateWorkspace;

    protected static string $resource = DataTemplateResource::class;

    protected string $view = 'filament.resources.data-templates.pages.manage-data-template';

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    public function getWorkspaceConfig(): array
    {
        /** @var DataTemplate $record */
        $record = $this->getRecord();

        return $this->buildDataTemplateWorkspaceConfig($record);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveDataset(array $payload): array
    {
        /** @var DataTemplate $record */
        $record = $this->getRecord();

        return $this->persistDataTemplatePayload($payload, $record);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveRow(array $payload): array
    {
        /** @var DataTemplate $record */
        $record = $this->getRecord();

        return $this->persistDataTemplateRow($record, $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteRow(int $rowId): array
    {
        /** @var DataTemplate $record */
        $record = $this->getRecord();

        return $this->removeDataTemplateRow($record, $rowId);
    }
}
