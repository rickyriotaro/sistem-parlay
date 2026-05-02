<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $fillable = [
        'api_id', 'name', 'code', 'logo', 'country',
        'is_national', 'venue_name', 'venue_city', 'venue_capacity', 'elo_rating',
    ];

    protected $casts = [
        'is_national' => 'boolean',
    ];

    public function homeFixtures(): HasMany
    {
        return $this->hasMany(Fixture::class, 'home_team_id');
    }

    public function awayFixtures(): HasMany
    {
        return $this->hasMany(Fixture::class, 'away_team_id');
    }

    public function standings(): HasMany
    {
        return $this->hasMany(Standing::class);
    }

    public function allFixtures()
    {
        return Fixture::where('home_team_id', $this->id)
            ->orWhere('away_team_id', $this->id)
            ->orderBy('match_date', 'desc');
    }

    public function recentForm(int $count = 5)
    {
        return $this->allFixtures()
            ->where('status', 'FT')
            ->take($count)
            ->get();
    }
}
