<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Episode extends Model
{
    protected $fillable = [
        'program_id', 'season_number', 'episode_number', 'title',
        'synopsis', 'duration_minutes', 'thumbnail_url', 'video_url',
        'air_date', 'is_free',
    ];

    protected function casts(): array
    {
        return [
            'air_date' => 'date',
            'is_free' => 'boolean',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
