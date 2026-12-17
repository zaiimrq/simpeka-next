<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Template extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'file_path',
        'original_filename',
        'description',
        'page_count',
        'acroform_schema',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'page_count' => 'integer',
            'acroform_schema' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $template): void {
            if ($template->wasChanged('file_path')) {
                $oldPath = $template->getOriginal('file_path');

                if (filled($oldPath) && $oldPath !== $template->file_path) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        });

        static::deleted(function (self $template): void {
            if (filled($template->file_path)) {
                Storage::disk('public')->delete($template->file_path);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customTemplates(): HasMany
    {
        return $this->hasMany(CustomTemplate::class);
    }
}
