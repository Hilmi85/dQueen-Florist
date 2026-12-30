<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class Category extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::forceDeleting(function (Category $category): void {
            if ($category->products()->withTrashed()->exists()) {
                throw new RuntimeException('Kategori tidak dapat dihapus permanen karena masih memiliki produk terkait.');
            }
        });

        static::forceDeleted(function (Category $category): void {
            \App\Support\SafeStorage::delete('public', $category->image_path, 'categories');
        });
    }

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image_path',
        'is_active',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
