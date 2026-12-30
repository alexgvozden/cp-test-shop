<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description', 'image',
        'type', 'option_name', 'grind_options', 'price_cents', 'featured', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'grind_options' => 'array',
            'price_cents' => 'integer',
            'featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** @return array<int, string> */
    public function grindChoices(): array
    {
        return is_array($this->grind_options) ? $this->grind_options : [];
    }

    public function hasGrindChoice(): bool
    {
        return count($this->grindChoices()) > 0;
    }

    public function imageUrl(): string
    {
        return asset('images/products/'.$this->image);
    }
}
