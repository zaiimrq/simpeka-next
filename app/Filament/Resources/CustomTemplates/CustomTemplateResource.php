<?php

namespace App\Filament\Resources\CustomTemplates;

use App\Filament\Resources\CustomTemplates\Pages\CreateCustomTemplate;
use App\Filament\Resources\CustomTemplates\Pages\EditCustomTemplate;
use App\Filament\Resources\CustomTemplates\Pages\ListCustomTemplates;
use App\Models\CustomTemplate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CustomTemplateResource extends Resource
{
    protected static ?string $model = CustomTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static ?string $navigationLabel = 'Custom Template';

    protected static ?string $modelLabel = 'Custom Template';

    protected static ?string $pluralModelLabel = 'Custom Template';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Dokumen')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('template.name')
                    ->label('Template PDF')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('dataTemplate.name')
                    ->label('Data Template')
                    ->placeholder('Isi Manual')
                    ->sortable(),

                TextColumn::make('dataTemplateRow.lookup_key')
                    ->label('Kode Jadwal')
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('fields_count')
                    ->label('AcroForm')
                    ->counts('fields')
                    ->suffix(' field')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => $state ===
                        CustomTemplate::STATUS_FINAL
                            ? 'Final'
                            : 'Draft',
                    )
                    ->color(
                        fn (string $state): string => $state ===
                        CustomTemplate::STATUS_FINAL
                            ? 'success'
                            : 'gray',
                    )
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('template_id')
                    ->label('Template PDF')
                    ->relationship('template', 'name'),

                SelectFilter::make('data_template_id')
                    ->label('Data Template')
                    ->relationship('dataTemplate', 'name'),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        CustomTemplate::STATUS_DRAFT => 'Draft',
                        CustomTemplate::STATUS_FINAL => 'Final',
                    ]),
            ])
            ->actions([EditAction::make(), DeleteAction::make()])
            ->bulkActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomTemplates::route('/'),
            'create' => CreateCustomTemplate::route('/create'),
            'edit' => EditCustomTemplate::route('/{record}/edit'),
        ];
    }
}
