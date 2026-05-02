<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Fixture extends Model
{
    protected $fillable = [
        'api_id', 'league_id', 'season', 'round',
        'home_team_id', 'away_team_id', 'match_date',
        'status', 'status_long', 'elapsed',
        'home_goals', 'away_goals',
        'home_goals_ht', 'away_goals_ht',
        'venue', 'referee',
        'statistics', 'events', 'lineups',
    ];

    protected $casts = [
        'match_date' => 'datetime',
        'statistics' => 'array',
        'events' => 'array',
        'lineups' => 'array',
    ];

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function prediction(): HasOne
    {
        return $this->hasOne(Prediction::class);
    }

    public function getResultAttribute(): ?string
    {
        if ($this->status !== 'FT') return null;
        if ($this->home_goals > $this->away_goals) return 'HOME';
        if ($this->home_goals < $this->away_goals) return 'AWAY';
        return 'DRAW';
    }

    public function getTotalGoalsAttribute(): ?int
    {
        if ($this->home_goals === null || $this->away_goals === null) return null;
        return $this->home_goals + $this->away_goals;
    }

    public function getScoreAttribute(): ?string
    {
        if ($this->home_goals === null) return null;
        return $this->home_goals . '-' . $this->away_goals;
    }

    public function scopeFinished($query)
    {
        return $query->where('status', 'FT');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'NS');
    }

    public function scopeToday($query)
    {
        return $query->whereDate('match_date', today());
    }
}
