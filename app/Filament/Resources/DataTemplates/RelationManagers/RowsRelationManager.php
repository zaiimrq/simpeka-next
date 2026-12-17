<?php

namespace App\Filament\Resources\DataTemplates\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RowsRelationManager extends RelationManager
{
    protected static string $relationship = 'rows';

    protected static ?string $title = 'Baris Jadwal';

    public function form(Schema $schema): Schema
    {
        $ownerColumns = $this->getOwnerRecord()->columns;
        $dynamicFields = [];

        if (is_array($ownerColumns) && $ownerColumns !== []) {
            foreach ($ownerColumns as $col) {
                if (! is_array($col) || empty($col['key'])) {
                    continue;
                }

                $key = (string) $col['key'];
                $label = (string) ($col['label'] ?? $key);
                $type = (string) ($col['type'] ?? 'string');

                $input = TextInput::make("data.{$key}")
                    ->label($label)
                    ->nullable();

                if ($type === 'integer') {
                    $input->numeric();
                } elseif ($type === 'time') {
                    $input->placeholder('Contoh: 07:30');
                } elseif ($type === 'date') {
                    $input->placeholder('Contoh: 2026-12-17');
                }

                $dynamicFields[] = $input;
            }
        } else {
            $dynamicFields[] = KeyValue::make('data')
                ->label('Data Kolom (Key-Value)')
                ->columnSpanFull();
        }

        return $schema->components([
            Section::make('Identitas Baris')
                ->columns(2)
                ->schema([
                    TextInput::make('row_label')
                        ->label('Label Dropdown')
                        ->placeholder(
                            'Contoh: IW-1634 | Wings Air | Wamena - Jayapura (07:30)',
                        )
                        ->required()
                        ->columnSpanFull()
                        ->maxLength(255),

                    TextInput::make('lookup_key')
                        ->label('Kode Pencarian Cepat')
                        ->placeholder('Contoh: IW-1634')
                        ->maxLength(100),

                    TextInput::make('sort_order')
                        ->label('Urutan')
                        ->numeric()
                        ->default(0),

                    Toggle::make('is_active')->label('Aktif')->default(true),
                ]),

            Section::make('Isi Data Jadwal')
                ->columns(2)
                ->schema($dynamicFields),
        ]);
    }

    public function table(Table $table): Table
    {
        $columns = [
            TextColumn::make('sort_order')->label('#')->sortable(),

            TextColumn::make('lookup_key')
                ->label('Kode')
                ->searchable()
                ->placeholder('-'),

            TextColumn::make('row_label')
                ->label('Label Jadwal')
                ->searchable()
                ->wrap(),
        ];

        // Tampilkan maksimal 3 kolom dinamis pertama agar tabel tetap ringkas
        $ownerColumns = $this->getOwnerRecord()->columns;
        if (is_array($ownerColumns)) {
            $previewColumns = array_slice(
                array_filter(
                    $ownerColumns,
                    fn ($col): bool => is_array($col) &&
                        ! empty($col['key']) &&
                        $col['key'] !== 'no',
                ),
                0,
                3,
            );

            foreach ($previewColumns as $col) {
                $columns[] = TextColumn::make("data.{$col['key']}")
                    ->label((string) ($col['label'] ?? $col['key']))
                    ->placeholder('-')
                    ->toggleable();
            }
        }

        $columns[] = IconColumn::make('is_active')->label('Aktif')->boolean();

        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns($columns)
            ->headerActions([CreateAction::make()])
            ->actions([EditAction::make(), DeleteAction::make()])
            ->bulkActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
