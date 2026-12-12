<?php

namespace App\Models;

use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    public const NAMES_CACHE_KEY = 'assistant.product_names';

    protected static function booted(): void
    {
        $refresh = function () {
            \Illuminate\Support\Facades\Cache::forget(self::NAMES_CACHE_KEY);
            \App\Support\CatalogCache::flush();
        };
        static::saved($refresh);
        static::deleted($refresh);
    }

    protected $fillable = ['category_id', 'name', 'name_en', 'description', 'description_en', 'price', 'image_path', 'is_available', 'is_featured', 'stock_quantity'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_available' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return Media::url($this->image_path);
    }

    /** English text in the English site, Arabic otherwise (or when no English text was entered). */
    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'en' && filled($this->name_en) ? $this->name_en : (string) $this->name;
    }

    public function getDisplayDescriptionAttribute(): ?string
    {
        return app()->getLocale() === 'en' && filled($this->description_en) ? $this->description_en : $this->description;
    }
}
