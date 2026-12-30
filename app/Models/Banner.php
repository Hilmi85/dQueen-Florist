<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    protected static function booted(): void
    {
        static::deleted(function (Banner $banner): void {
            if ($banner->image_path) {
                \App\Support\SafeStorage::delete('public', $banner->image_path, 'banners');
            }
        });
    }

    protected $fillable = [
        'title',
        'subtitle',
        'image_path',
        'button_label',
        'button_link',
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
