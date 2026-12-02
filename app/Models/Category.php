<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'top_group', 'sort_order'];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }
}
