<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Recipe extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'title',
        'intro',
        'category',
        'cut_group',
        'cut',
        'short_cut',
        'time',
        'ingredients',
        'steps',
        'footnote',
        'tip_title',
        'tip',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'ingredients' => 'array',
            'steps' => 'array',
        ];
    }

    /**
     * Get image public URL for API responses.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->image_path) {
                    return null;
                }
                return '/storage/' . ltrim($this->image_path, '/');
            }
        );
    }
}

