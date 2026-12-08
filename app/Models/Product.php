<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Note: `active_slug` is a database-generated virtual column (read-only)
 * and is intentionally excluded from mass assignment.
 */
#[Fillable([
    'category_id',
    'name',
    'slug',
    'description',
    'price',
    'is_available',
    'is_published',
    'is_featured',
    'meta_title',
    'meta_description',
    'archived_at',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'price' => 'integer',
            'is_available' => 'boolean',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'archived_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Owning food-type category.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id', 'id');
    }

    /**
     * Ordered gallery images belonging to this product.
     *
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id', 'id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Primary gallery image for this product, if designated.
     *
     * @return HasOne<ProductImage, $this>
     */
    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class, 'product_id', 'id')
            ->where('is_primary', true);
    }

    /**
     * Canonical public visibility predicate (ADR-009, ADR-010, ADR-011).
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->where('is_available', true)
            ->whereNull('archived_at')
            ->whereNull('deleted_at')
            ->whereHas('category', static fn (Builder $q): Builder => $q->where('is_active', true));
    }

    public function isPubliclyVisible(): bool
    {
        return $this->is_published
            && $this->is_available
            && $this->archived_at === null
            && $this->deleted_at === null
            && $this->price >= 0
            && ($this->category?->is_active === true);
    }

    public function resolvePrimaryImageUrl(): ?string
    {
        $image = $this->relationLoaded('primaryImage')
            ? ($this->primaryImage ?? ($this->relationLoaded('images') ? $this->images->first() : null))
            : ($this->relationLoaded('images') ? $this->images->first() : null);

        if ($image === null || $image->path === '') {
            return null;
        }

        return $image->disk === 'public'
            ? '/storage/' . ltrim($image->path, '/')
            : Storage::disk($image->disk)->url($image->path);
    }
}
