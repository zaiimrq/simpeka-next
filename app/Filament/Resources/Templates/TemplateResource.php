<?php

namespace App\Filament\Resources\Templates;

use App\Filament\Resources\Templates\Pages\CreateTemplate;
use App\Filament\Resources\Templates\Pages\EditTemplate;
use App\Filament\Resources\Templates\Pages\ListTemplates;
use App\Models\Template;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class TemplateResource extends Resource
{
    protected static ?string $model = Template::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-arrow-up';

    protected static ?string $navigationLabel = 'Template PDF';

    protected static ?string $modelLabel = 'Template PDF';

    protected static ?string $pluralModelLabel = 'Template PDF';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Upload Template PDF AcroForm')
                ->description(
                    'Unggah master file PDF yang sudah berisi field AcroForm (Text Field atau Pushbutton Image).',
                )
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Template')
                        ->placeholder('Contoh: Tiket Pesawat A4')
                        ->required()
                        ->maxLength(255),

                    FileUpload::make('file_path')
                        ->label('File PDF Template (AcroForm)')
                        ->disk('public')
                        ->directory('templates')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240)
                        ->storeFileNamesIn('original_filename')
                        ->downloadable()
                        ->openable()
                        ->required()
                        ->helperText(
                            'Format wajib .pdf, ukuran maksimal 10 MB.',
                        ),

                    Textarea::make('description')
                        ->label('Keterangan')
                        ->placeholder(
                            'Catatan penggunaan atau versi template (opsional).',
                        )
                        ->rows(2)
                        ->nullable(),

                    Toggle::make('is_active')
                        ->label('Aktif (tampil di pilihan Custom Template)')
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Template')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('original_filename')
                    ->label('Nama File')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('custom_templates_count')
                    ->label('Dipakai')
                    ->counts('customTemplates')
                    ->suffix(' dokumen')
                    ->sortable(),

                IconColumn::make('is_active')->label('Aktif')->boolean(),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Status Aktif')])
            ->actions([
                Action::make('view_pdf')
                    ->label('Lihat PDF')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(
                        fn (Template $record): string => route(
                            'templates.pdf',
                            ['template' => $record->id],
                            false,
                        ),
                    )
                    ->openUrlInNewTab(),
                EditAction::make(),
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
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->before(function (
                        Collection $records,
                        DeleteBulkAction $action,
                    ): void {
                        $used = $records->filter(
                            fn (Template $record): bool => $record
                                ->customTemplates()
                                ->exists(),
                        );

                        if ($used->isNotEmpty()) {
                            Notification::make()
                                ->title('Sebagian template masih digunakan')
                                ->body(
                                    'Hapus atau pindahkan Custom Template yang memakai template terpilih terlebih dahulu.',
                                )
                                ->warning()
                                ->send();

                            $action->halt();
                        }
                    }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTemplates::route('/'),
            'create' => CreateTemplate::route('/create'),
            'edit' => EditTemplate::route('/{record}/edit'),
        ];
    }
}
