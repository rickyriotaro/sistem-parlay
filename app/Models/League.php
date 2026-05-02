<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class League extends Model
{
    protected $fillable = [
        'api_id', 'name', 'type', 'logo', 'country',
        'country_code', 'country_flag', 'current_season', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function fixtures(): HasMany
    {
        return $this->hasMany(Fixture::class);
    }

    public function standings(): HasMany
    {
        return $this->hasMany(Standing::class);
    }
}
