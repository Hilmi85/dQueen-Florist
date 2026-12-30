<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Catalog extends Model
{
    use SoftDeletes;

    protected static function booted(): void
    {
        static::forceDeleted(function (Catalog $catalog): void {
            \App\Support\SafeStorage::delete('local', $catalog->pdf_path, 'catalogs/pdf');
            \App\Support\SafeStorage::delete('public', $catalog->thumbnail_path, 'catalogs/thumbnails');
        });
    }

    protected $fillable = [
        'title',
        'description',
        'pdf_path',
        'thumbnail_path',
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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('title');
    }
}
