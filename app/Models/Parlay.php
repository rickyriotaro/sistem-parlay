<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Parlay extends Model
{
    protected $fillable = [
        'name', 'total_probability', 'combined_odds',
        'confidence', 'risk_level', 'status', 'type',
        'legs_count', 'legs_won',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ParlayItem::class);
    }

    public function getRiskColorAttribute(): string
    {
        return match($this->risk_level) {
            'low' => '#22c55e',
            'medium' => '#f59e0b',
            'high' => '#ef4444',
            default => '#6b7280',
        };
    }
}
