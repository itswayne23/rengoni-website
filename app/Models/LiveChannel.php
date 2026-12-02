<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveChannel extends Model
{
    protected $fillable = [
        'name', 'slug', 'tagline', 'stream_url', 'poster_url', 'is_live', 'viewer_count',
    ];

    protected function casts(): array
    {
        return [
            'is_live' => 'boolean',
        ];
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(EpgSchedule::class)->orderBy('start_time');
    }
}
