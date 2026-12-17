<?php

namespace App\Filament\Resources\DataTemplates;

use App\Filament\Resources\DataTemplates\Pages\CreateDataTemplate;
use App\Filament\Resources\DataTemplates\Pages\EditDataTemplate;
use App\Filament\Resources\DataTemplates\Pages\ListDataTemplates;
use App\Filament\Resources\DataTemplates\RelationManagers\RowsRelationManager;
use App\Models\DataTemplate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DataTemplateResource extends Resource
{
    protected static ?string $model = DataTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-table-cells';

    protected static ?string $navigationLabel = 'Data Template';

    protected static ?string $modelLabel = 'Data Template';

    protected static ?string $pluralModelLabel = 'Data Template';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Dataset')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Data Template')
                        ->placeholder(
                            'Contoh: Jadwal Penerbangan Langsung dari Wamena',
                        )
                        ->required()
                        ->maxLength(255),

                    TextInput::make('slug')
                        ->label('Slug')
                        ->placeholder('Otomatis dari nama jika dikosongkan')
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),

                    Select::make('category')
                        ->label('Kategori Moda')
                        ->options([
                            'pesawat' => 'Pesawat',
                            'kapal' => 'Kapal',
                            'kereta' => 'Kereta',
                            'bus' => 'Bus / Travel',
                            'lainnya' => 'Lainnya',
                        ])
                        ->default('pesawat')
                        ->required(),

                    TextInput::make('primary_display_key')
                        ->label('Key Utama (Label)')
                        ->placeholder('Contoh: nomor_penerbangan')
                        ->maxLength(100),

                    TextInput::make('section_title')
                        ->label('Judul Bagian / Sub-Tabel')
                        ->placeholder('Contoh: BAGIAN 1 - LANGSUNG DARI WAMENA')
                        ->columnSpanFull()
                        ->maxLength(255),

                    Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(2)
                        ->columnSpanFull()
                        ->nullable(),

                    Toggle::make('is_active')
                        ->label('Aktif (tampil di pilihan Custom Template)')
                        ->default(true),
                ]),

            Section::make('Definisi Kolom Dinamis')
                ->description(
                    'Setiap jenis jadwal dapat memiliki kolom berbeda. Pencocokan ke AcroForm memakai key maupun label setelah dinormalisasi ke snake_case.',
                )
                ->schema([
                    Repeater::make('columns')
                        ->label('Daftar Kolom')
                        ->schema([
                            TextInput::make('key')
                                ->label('Key Kolom')
                                ->placeholder('nomor_penerbangan')
                                ->regex('/^[a-z0-9_]+$/')
                                ->validationMessages([
                                    'regex' => 'Gunakan huruf kecil, angka, dan underscore (snake_case).',
                                ])
                                ->required(),

                            TextInput::make('label')
                                ->label('Label Tampilan')
                                ->placeholder('Nomor Penerbangan')
                                ->required(),

                            Select::make('type')
                                ->label('Tipe')
                                ->options([
                                    'string' => 'Teks',
                                    'integer' => 'Angka',
                                    'time' => 'Jam',
                                    'date' => 'Tanggal',
                                ])
                                ->default('string')
                                ->required(),
                        ])
                        ->columns(3)
                        ->minItems(1)
                        ->defaultItems(1)
                        ->reorderable()
                        ->cloneable()
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Data Template')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category')
                    ->label('Moda')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => ucfirst($state),
                    )
                    ->sortable(),

                TextColumn::make('columns')
                    ->label('Jumlah Kolom')
                    ->formatStateUsing(
                        fn ($state): string => (is_array($state)
                            ? count($state)
                            : 0).' kolom',
                    ),

                TextColumn::make('rows_count')
                    ->label('Jumlah Jadwal')
                    ->counts('rows')
                    ->suffix(' baris')
                    ->sortable(),

                IconColumn::make('is_active')->label('Aktif')->boolean(),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Kategori Moda')
                    ->options([
                        'pesawat' => 'Pesawat',
                        'kapal' => 'Kapal',
                        'kereta' => 'Kereta',
                        'bus' => 'Bus / Travel',
                        'lainnya' => 'Lainnya',
                    ]),
            ])
            ->actions([EditAction::make(), DeleteAction::make()])
            ->bulkActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getRelations(): array
    {
        return [RowsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDataTemplates::route('/'),
            'create' => CreateDataTemplate::route('/create'),
            'edit' => EditDataTemplate::route('/{record}/edit'),
        ];
    }
}
