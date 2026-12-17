<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Barcode extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'symbology',
        'content',
        'options',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $barcode): void {
            if ($barcode->wasChanged('image_path')) {
                $oldPath = $barcode->getOriginal('image_path');

                if (filled($oldPath) && $oldPath !== $barcode->image_path) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        });

        static::deleted(function (self $barcode): void {
            if (filled($barcode->image_path)) {
                Storage::disk('public')->delete($barcode->image_path);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customTemplateFields(): HasMany
    {
        return $this->hasMany(CustomTemplateField::class);
    }
}
