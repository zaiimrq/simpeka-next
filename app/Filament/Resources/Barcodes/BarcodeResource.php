<?php

namespace App\Filament\Resources\Barcodes;

use App\Filament\Resources\Barcodes\Pages\CreateBarcode;
use App\Filament\Resources\Barcodes\Pages\EditBarcode;
use App\Filament\Resources\Barcodes\Pages\ListBarcodes;
use App\Models\Barcode;
use App\Models\CustomTemplateField;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

class BarcodeResource extends Resource
{
    public const SYMBOLOGIES = [
        'pdf417' => 'PDF417',
        'qrcode' => 'QR Code',
        'code128' => 'Code 128',
        'code39' => 'Code 39',
        'ean13' => 'EAN-13',
        'datamatrix' => 'Data Matrix',
        'azteccode' => 'Aztec Code',
        'interleaved2of5' => 'Interleaved 2 of 5',
    ];

    protected static ?string $model = Barcode::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static ?string $navigationLabel = 'Barcode & QR';

    protected static ?string $modelLabel = 'Barcode';

    protected static ?string $pluralModelLabel = 'Barcode & QR';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->addSelect([
            'custom_template_fields_count' => CustomTemplateField::query()
                ->selectRaw('count(*)')
                ->whereColumn(
                    'custom_template_fields.barcode_id',
                    'barcodes.id',
                ),
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('Belum ada Barcode atau QR Code')
            ->emptyStateDescription(
                'Buat barcode (PDF417, QR Code, Code 128, dan lainnya) untuk digunakan pada field Gambar di Custom Template.',
            )
            ->columns([
                ImageColumn::make('image_preview')
                    ->label('Pratinjau')
                    ->state(function (Barcode $record): ?string {
                        if (
                            blank($record->image_path) ||
                            ! Storage::disk('public')->exists(
                                $record->image_path,
                            )
                        ) {
                            return null;
                        }

                        return route(
                            'barcodes.image',
                            ['barcode' => $record->id],
                            false,
                        );
                    })
                    ->height(40)
                    ->extraImgAttributes([
                        'class' => 'rounded border border-gray-300 bg-white object-contain p-0.5',
                    ]),

                TextColumn::make('name')
                    ->label('Nama Barcode')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('symbology')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => self::SYMBOLOGIES[
                            $state
                        ] ?? strtoupper($state),
                    )
                    ->sortable(),

                TextColumn::make('content')
                    ->label('Isi / Kode')
                    ->limit(40)
                    ->tooltip(
                        fn (
                            Barcode $record,
                        ): string => (string) $record->content,
                    )
                    ->searchable(),

                TextColumn::make('custom_template_fields_count')
                    ->label('Dipakai')
                    ->suffix(' field')
                    ->sortable(),

                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('symbology')
                    ->label('Jenis Simbologi')
                    ->options(self::SYMBOLOGIES),
            ])
            ->actions([
                Action::make('open_image')
                    ->label('Lihat PNG')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->visible(
                        fn (Barcode $record): bool => filled(
                            $record->image_path,
                        ) &&
                            Storage::disk('public')->exists(
                                $record->image_path,
                            ),
                    )
                    ->url(
                        fn (Barcode $record): string => route(
                            'barcodes.image',
                            ['barcode' => $record->id],
                            false,
                        ),
                    )
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (
                        Barcode $record,
                        DeleteAction $action,
                    ): void {
                        if (
                            CustomTemplateField::query()
                                ->where('barcode_id', $record->id)
                                ->exists()
                        ) {
                            Notification::make()
                                ->title('Barcode tidak dapat dihapus')
                                ->body(
                                    'Barcode ini masih digunakan oleh dokumen Custom Template. Ganti pilihan barcode pada dokumen tersebut terlebih dahulu.',
                                )
                                ->warning()
                                ->send();

                            $action->halt();
                        }
                    })
                    ->after(function (Barcode $record): void {
                        if (filled($record->image_path)) {
                            Storage::disk('public')->delete(
                                $record->image_path,
                            );
                        }
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (
                            Collection $records,
                            DeleteBulkAction $action,
                        ): void {
                            $used = CustomTemplateField::query()
                                ->whereIn('barcode_id', $records->pluck('id'))
                                ->exists();

                            if ($used) {
                                Notification::make()
                                    ->title('Sebagian barcode masih digunakan')
                                    ->body(
                                        'Lepaskan barcode dari Custom Template yang memakainya sebelum menghapus massal.',
                                    )
                                    ->warning()
                                    ->send();

                                $action->halt();
                            }
                        })
                        ->after(function (Collection $records): void {
                            $paths = $records
                                ->pluck('image_path')
                                ->filter()
                                ->values()
                                ->all();
                            if ($paths !== []) {
                                Storage::disk('public')->delete($paths);
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBarcodes::route('/'),
            'create' => CreateBarcode::route('/create'),
            'edit' => EditBarcode::route('/{record}/edit'),
        ];
    }
}
