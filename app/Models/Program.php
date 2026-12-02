<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = [
        'title', 'slug', 'type', 'category_id', 'tagline', 'synopsis',
        'language', 'release_year', 'age_rating', 'duration_minutes',
        'total_seasons', 'poster_url', 'backdrop_url', 'video_url', 'youtube_playlist_url',
        'cast_list', 'director', 'tags', 'air_schedule',
        'is_featured', 'is_trending', 'is_new_release', 'is_premium', 'views_count',
    ];

    protected function casts(): array
    {
        return [
            'cast_list' => 'array',
            'tags' => 'array',
            'is_featured' => 'boolean',
            'is_trending' => 'boolean',
            'is_new_release' => 'boolean',
            'is_premium' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function episodes(): HasMany
    {
        return $this->hasMany(Episode::class)->orderBy('season_number')->orderBy('episode_number');
    }
}
