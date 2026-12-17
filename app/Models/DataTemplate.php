<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class DataTemplate extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'category',
        'section_title',
        'description',
        'columns',
        'primary_display_key',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'columns' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->slug) && filled($model->name)) {
                $baseSlug = Str::slug($model->name);
                $slug = $baseSlug;
                $counter = 2;

                while (static::query()->where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }

                $model->slug = $slug;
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

    public function rows(): HasMany
    {
        return $this->hasMany(DataTemplateRow::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeRows(): HasMany
    {
        return $this->rows()->where('is_active', true);
    }

    public function customTemplates(): HasMany
    {
        return $this->hasMany(CustomTemplate::class);
    }
}
