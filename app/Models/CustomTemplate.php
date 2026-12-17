<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class CustomTemplate extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_FINAL = 'final';

    /** @var array<int, string> */
    private array $pendingImageDeletes = [];

    protected $fillable = [
        'template_id',
        'data_template_id',
        'data_template_row_id',
        'user_id',
        'title',
        'status',
        'flatten_pdf',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'flatten_pdf' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Catat path gambar child sebelum cascade SQL menghapus baris custom_template_fields
        static::deleting(function (self $customTemplate): void {
            $customTemplate->pendingImageDeletes = $customTemplate
                ->fields()
                ->whereNotNull('uploaded_image_path')
                ->pluck('uploaded_image_path')
                ->filter()
                ->values()
                ->all();
        });

        static::deleted(function (self $customTemplate): void {
            if ($customTemplate->pendingImageDeletes !== []) {
                Storage::disk('public')->delete(
                    $customTemplate->pendingImageDeletes,
                );
                $customTemplate->pendingImageDeletes = [];
            }
        });
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DRAFT);
    }

    public function scopeFinal(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FINAL);
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isFinal(): bool
    {
        return $this->status === self::STATUS_FINAL;
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function dataTemplate(): BelongsTo
    {
        return $this->belongsTo(DataTemplate::class);
    }

    public function dataTemplateRow(): BelongsTo
    {
        return $this->belongsTo(DataTemplateRow::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CustomTemplateField::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
