<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class CustomTemplateField extends Model
{
    public const SOURCE_AUTO = 'auto';

    public const SOURCE_MANUAL = 'manual';

    public const NATIVE_TEXT = 'PDFTextField';

    public const NATIVE_BUTTON = 'PDFButton';

    public const MODE_TEXT = 'text';

    public const MODE_IMAGE = 'image';

    public const IMAGE_SOURCE_UPLOAD = 'upload';

    public const IMAGE_SOURCE_BARCODE = 'barcode';

    protected $fillable = [
        'custom_template_id',
        'barcode_id',
        'field_name',
        'matched_column_key',
        'value_source',
        'native_kind',
        'mode',
        'is_multiline',
        'default_text',
        'text_value',
        'image_source_type',
        'uploaded_image_path',
        'image_original_name',
        'page_number',
        'widget_positions',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_multiline' => 'boolean',
            'page_number' => 'integer',
            'widget_positions' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $field): void {
            if ($field->wasChanged('uploaded_image_path')) {
                $oldPath = $field->getOriginal('uploaded_image_path');

                if (
                    filled($oldPath) &&
                    $oldPath !== $field->uploaded_image_path
                ) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        });

        static::deleted(function (self $field): void {
            if (filled($field->uploaded_image_path)) {
                Storage::disk('public')->delete($field->uploaded_image_path);
            }
        });
    }

    public function isAutoFilled(): bool
    {
        return $this->value_source === self::SOURCE_AUTO;
    }

    public function isImageMode(): bool
    {
        return $this->mode === self::MODE_IMAGE;
    }

    public function isTextMode(): bool
    {
        return $this->mode === self::MODE_TEXT;
    }

    public function activeImagePath(): ?string
    {
        if (! $this->isImageMode()) {
            return null;
        }

        if ($this->image_source_type === self::IMAGE_SOURCE_BARCODE) {
            return $this->barcode?->image_path;
        }

        return $this->uploaded_image_path;
    }

    public function customTemplate(): BelongsTo
    {
        return $this->belongsTo(CustomTemplate::class);
    }

    public function barcode(): BelongsTo
    {
        return $this->belongsTo(Barcode::class);
    }
}
