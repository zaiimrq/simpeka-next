<?php

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\TemplateResource;
use App\Models\Template;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTemplate extends EditRecord
{
    protected static string $resource = TemplateResource::class;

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
                            'Template ini masih digunakan oleh dokumen Custom Template.',
                        )
                        ->warning()
                        ->send();

                    $action->halt();
                }
            }),
        ];
    }
}
