<?php

namespace App\Filament\Resources\CustomTemplates\Schemas;

use Filament\Schemas\Schema;

class CustomTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }
}
