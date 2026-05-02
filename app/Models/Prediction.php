<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediction extends Model
{
    protected $fillable = [
        'fixture_id',
        'home_win_prob', 'draw_prob', 'away_win_prob',
        'over_15_prob', 'over_25_prob', 'over_35_prob', 'btts_prob',
        'predicted_outcome', 'predicted_score',
        'confidence', 'risk_level',
        'poisson_data', 'elo_data', 'form_data', 'h2h_data',
        'correct_scores',
        'ai_analysis', 'ai_key_factors',
        // Phase 1: Premium fields
        'xg_home', 'xg_away',
        'home_strength', 'away_strength',
        'home_attack_score', 'home_defense_score',
        'away_attack_score', 'away_defense_score',
        'confidence_score', 'confidence_breakdown',
        'home_goal_trend', 'away_goal_trend',
        'home_clean_sheet_rate', 'away_clean_sheet_rate',
        'home_over25_rate', 'away_over25_rate',
        'is_correct', 'actual_outcome',
    ];

    protected $casts = [
        'poisson_data' => 'array',
        'elo_data' => 'array',
        'form_data' => 'array',
        'h2h_data' => 'array',
        'correct_scores' => 'array',
        'ai_key_factors' => 'array',
        'confidence_breakdown' => 'array',
        'home_goal_trend' => 'array',
        'away_goal_trend' => 'array',
        'is_correct' => 'boolean',
    ];

    public function fixture(): BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }

    public function getConfidenceStarsAttribute(): string
    {
        return str_repeat('⭐', $this->confidence);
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

    /**
     * Get strength badge (Elite, Strong, Average, Weak)
     */
    public function getHomeStrengthBadgeAttribute(): string
    {
        return self::strengthBadge($this->home_strength);
    }

    public function getAwayStrengthBadgeAttribute(): string
    {
        return self::strengthBadge($this->away_strength);
    }

    public function getConfidenceGradeAttribute(): string
    {
        $s = $this->confidence_score ?? 0;
        if ($s >= 85) return 'S';
        if ($s >= 70) return 'A';
        if ($s >= 55) return 'B';
        if ($s >= 40) return 'C';
        return 'D';
    }

    public function getConfidenceColorAttribute(): string
    {
        return match($this->confidence_grade) {
            'S' => '#22c55e',
            'A' => '#10b981',
            'B' => '#f59e0b',
            'C' => '#f97316',
            'D' => '#ef4444',
            default => '#6b7280',
        };
    }

    public static function strengthBadge(?int $score): string
    {
        if ($score === null) return 'N/A';
        if ($score >= 80) return '🔥 Elite';
        if ($score >= 65) return '💪 Strong';
        if ($score >= 45) return '⚖️ Average';
        return '📉 Weak';
    }

    public static function strengthColor(?int $score): string
    {
        if ($score === null) return '#6b7280';
        if ($score >= 80) return '#22c55e';
        if ($score >= 65) return '#10b981';
        if ($score >= 45) return '#f59e0b';
        return '#ef4444';
    }
}
