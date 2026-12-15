<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $category
 * @property string|null $excerpt
 * @property string $body
 * @property string|null $author
 * @property string|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $references
 * @property string|null $image
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property ContentStatus $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'slug', 'title', 'category', 'excerpt', 'body', 'author', 'reviewed_by', 'reviewed_at', 'references', 'image',
    'seo_title', 'seo_description', 'status', 'published_at',
])]
class Post extends Model
{
    /** Mirrors the column defaults so new models have them before being reloaded. */
    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'reviewed_at' => 'date',
            'published_at' => 'datetime',
        ];
    }

    /** @param  Builder<self>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ContentStatus::Published)->where('published_at', '<=', now());
    }
}
