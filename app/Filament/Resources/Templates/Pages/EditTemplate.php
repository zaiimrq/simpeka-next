<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\Pages\Concerns\HandlesTemplateWorkspace;
use App\Filament\Resources\Templates\TemplateResource;
use App\Models\Template;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTemplate extends EditRecord
{
    use HandlesTemplateWorkspace;

    protected static string $resource = TemplateResource::class;

    protected string $view = 'filament.resources.templates.pages.manage-template';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->before(function (
                Template $record,
                DeleteAction $action,
            ): void {
                if ($record->customTemplates()->exists()) {
                    Notification::make()
                        ->title('Template tidak dapat dihapus')
                        ->body(
                            'Template ini masih digunakan oleh dokumen Custom Template. Nonaktifkan saja jika tidak ingin dipakai untuk dokumen baru.',
                        )
                        ->warning()
                        ->send();

                    $action->halt();
                }
            }),
        ];
    }

    public function getWorkspaceConfig(): array
    {
        /** @var Template $record */
        $record = $this->getRecord();

        return $this->buildTemplateWorkspaceConfig($record);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function saveTemplate(array $payload): array
    {
        /** @var Template $record */
        $record = $this->getRecord();

        return $this->persistTemplatePayload($payload, $record);
    }
}
