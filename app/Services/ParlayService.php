<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Parlay;
use App\Models\ParlayItem;
use App\Models\Prediction;
use Illuminate\Support\Collection;

class ParlayService
{
    /**
     * Create a parlay from selected predictions
     */
    public function createParlay(array $selections, string $name = null, string $type = 'custom'): Parlay
    {
        $parlay = Parlay::create([
            'name' => $name ?? 'Parlay ' . now()->format('d/m/Y H:i'),
            'type' => $type,
            'legs_count' => count($selections),
        ]);

        $combinedProb = 1;
        $combinedOdds = 1;

        foreach ($selections as $selection) {
            $prediction = Prediction::findOrFail($selection['prediction_id']);
            $fixture = Fixture::findOrFail($prediction->fixture_id);

            $probability = $this->getProbabilityForPick($prediction, $selection['bet_type'], $selection['bet_pick']);
            $odds = $this->probabilityToOdds($probability);

            ParlayItem::create([
                'parlay_id' => $parlay->id,
                'prediction_id' => $prediction->id,
                'fixture_id' => $fixture->id,
                'bet_type' => $selection['bet_type'],
                'bet_pick' => $selection['bet_pick'],
                'probability' => $probability,
                'odds' => round($odds, 2),
            ]);

            $combinedProb *= ($probability / 100);
            $combinedOdds *= $odds;
        }

        // Calculate parlay-level stats
        $confidence = $this->calculateParlayConfidence($combinedProb * 100, count($selections));
        $riskLevel = $this->calculateParlayRisk(count($selections), $combinedProb * 100);

        $parlay->update([
            'total_probability' => round($combinedProb * 100, 2),
            'combined_odds' => round($combinedOdds, 2),
            'confidence' => $confidence,
            'risk_level' => $riskLevel,
        ]);

        return $parlay->fresh(['items.prediction', 'items.fixture.homeTeam', 'items.fixture.awayTeam']);
    }

    /**
     * Generate Smart Recommendations — PHASE 3 UPGRADED
     */
    public function generateRecommendations(): array
    {
        $upcomingPredictions = Prediction::whereHas('fixture', function ($q) {
            $q->where('status', 'NS')
              ->where('match_date', '>=', now())
              ->where('match_date', '<=', now()->addDays(2));
        })
        ->with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league'])
        ->orderByDesc('confidence_score') // Use new premium confidence score
        ->get();

        if ($upcomingPredictions->isEmpty()) return [];

        $recommendations = [];

        // 1. 🛡️ SAFE PARLAY: Top confidence grade S/A picks, low risk
        $safePicks = $upcomingPredictions
            ->filter(fn($p) => ($p->confidence_score ?? 0) >= 65 && $p->risk_level !== 'high')
            ->take(3);
        if ($safePicks->count() >= 2) {
            $recommendations['safe'] = $this->buildRecommendation(
                '🛡️ Safe Parlay',
                'Pilihan paling aman — Confidence Grade A+ dan risk rendah',
                $safePicks, '1x2', 'recommended_safe'
            );
        }

        // 2. 💎 VALUE PARLAY: Medium confidence, good xG balance
        $valuePicks = $upcomingPredictions
            ->filter(fn($p) => ($p->confidence_score ?? 0) >= 50 && ($p->confidence_score ?? 0) < 75)
            ->sortByDesc(fn($p) => $this->getMaxProb($p))
            ->take(4);
        if ($valuePicks->count() >= 2) {
            $recommendations['value'] = $this->buildRecommendation(
                '💎 Value Parlay',
                'Balance antara risk dan reward — pick dengan value terbaik',
                $valuePicks, '1x2', 'recommended_value'
            );
        }

        // 3. ⚽ GOALS PARLAY: Best over 2.5 with high xG
        $overPicks = $upcomingPredictions
            ->filter(fn($p) => $p->over_25_prob >= 58 && ($p->xg_home ?? 0) + ($p->xg_away ?? 0) > 2.3)
            ->sortByDesc('over_25_prob')
            ->take(3);
        if ($overPicks->count() < 2) {
            // Fallback to just over_25_prob
            $overPicks = $upcomingPredictions->where('over_25_prob', '>=', 55)->sortByDesc('over_25_prob')->take(3);
        }
        if ($overPicks->count() >= 2) {
            $recommendations['over'] = $this->buildRecommendation(
                '⚽ Goals Parlay',
                'Match dengan xG tinggi — Over 2.5 goals expected!',
                $overPicks, 'over_under', 'recommended_over', 'over_25'
            );
        }

        // 4. 🧱 CLEAN SHEET PARLAY: Under 2.5 + low xG
        $underPicks = $upcomingPredictions
            ->filter(fn($p) => (100 - $p->over_25_prob) >= 55 && ($p->xg_home ?? 0) + ($p->xg_away ?? 0) < 2.3)
            ->sortByDesc(fn($p) => 100 - $p->over_25_prob)
            ->take(3);
        if ($underPicks->count() >= 2) {
            $recommendations['under'] = $this->buildRecommendation(
                '🧱 Defense Parlay',
                'Match defensif — xG rendah, Under 2.5 diperkirakan',
                $underPicks, 'over_under', 'recommended_under', 'under_25'
            );
        }

        // 5. 🔥 BOLD PARLAY: Higher risk, higher reward
        $boldPicks = $upcomingPredictions
            ->filter(fn($p) => ($p->confidence_score ?? 0) >= 40)
            ->take(5);
        if ($boldPicks->count() >= 3) {
            $recommendations['bold'] = $this->buildRecommendation(
                '🔥 Bold Parlay',
                'High risk, high reward — 5 legs buat yang berani!',
                $boldPicks, '1x2', 'recommended_bold'
            );
        }

        // 6. 🏆 ELITE PICKS: Only S-grade confidence (if available)
        $elitePicks = $upcomingPredictions
            ->filter(fn($p) => ($p->confidence_score ?? 0) >= 80)
            ->take(3);
        if ($elitePicks->count() >= 2) {
            $recommendations['elite'] = $this->buildRecommendation(
                '🏆 Elite Picks',
                'Grade S only — prediksi dengan confidence tertinggi',
                $elitePicks, '1x2', 'recommended_elite'
            );
        }

        return $recommendations;
    }

    /**
     * PHASE 3: Auto Safe Parlay Generator
     * Automatically generates the safest possible 2-3 leg parlay
     */
    public function generateAutoSafeParlay(): ?array
    {
        $candidates = Prediction::whereHas('fixture', function ($q) {
            $q->where('status', 'NS')
              ->where('match_date', '>=', now())
              ->where('match_date', '<=', now()->addDays(3));
        })
        ->with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league'])
        ->whereNotNull('confidence_score')
        ->orderByDesc('confidence_score')
        ->get();

        if ($candidates->count() < 2) return null;

        // Filter: only picks with confidence >= 60, risk != high, max probability >= 55%
        $safeCandidates = $candidates->filter(function ($p) {
            return ($p->confidence_score >= 60)
                && ($p->risk_level !== 'high')
                && ($this->getMaxProb($p) >= 55);
        });

        if ($safeCandidates->count() < 2) {
            // Relax criteria
            $safeCandidates = $candidates->filter(fn($p) => ($p->confidence_score ?? 0) >= 50 && $this->getMaxProb($p) >= 50);
        }

        if ($safeCandidates->count() < 2) return null;

        // Try 2-leg first (safer), then 3-leg
        $bestCombo = null;
        $bestScore = 0;

        $arr = $safeCandidates->take(8)->values(); // top 8 candidates

        // Try all 2-leg combos, find highest safety score
        for ($i = 0; $i < $arr->count(); $i++) {
            for ($j = $i + 1; $j < $arr->count(); $j++) {
                $picks = [$arr[$i], $arr[$j]];
                $score = $this->calculateSafetyScore($picks);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestCombo = $picks;
                }
            }
        }

        // Try 3-leg combos if improvement
        for ($i = 0; $i < min(6, $arr->count()); $i++) {
            for ($j = $i + 1; $j < min(7, $arr->count()); $j++) {
                for ($k = $j + 1; $k < min(8, $arr->count()); $k++) {
                    $picks = [$arr[$i], $arr[$j], $arr[$k]];
                    $score = $this->calculateSafetyScore($picks);
                    // Only use 3-leg if combined prob stays high
                    $prob = array_reduce($picks, fn($c, $p) => $c * ($this->getMaxProb($p) / 100), 1) * 100;
                    if ($score > $bestScore && $prob >= 15) {
                        $bestScore = $score;
                        $bestCombo = $picks;
                    }
                }
            }
        }

        if (!$bestCombo) return null;

        $combinedProb = array_reduce($bestCombo, fn($c, $p) => $c * ($this->getMaxProb($p) / 100), 1) * 100;

        return [
            'name' => '🤖 Auto Safe Parlay',
            'description' => 'AI-generated kombinasi teraman — ' . count($bestCombo) . ' legs',
            'safety_score' => round($bestScore),
            'picks' => collect($bestCombo)->map(fn($p) => $this->formatPickPremium($p, '1x2'))->values()->toArray(),
            'combined_prob' => round($combinedProb, 1),
            'combined_odds' => round(array_reduce($bestCombo, fn($c, $p) => $c * $this->probabilityToOdds($this->getMaxProb($p)), 1), 2),
            'legs_count' => count($bestCombo),
            'type' => 'auto_safe',
        ];
    }

    /**
     * PHASE 3: Smart Parlay Risk Limiter
     * Validates a parlay and returns risk warnings
     */
    public function analyzeRisk(array $selections): array
    {
        $warnings = [];
        $riskScore = 0;

        // 1. Too many legs
        $legCount = count($selections);
        if ($legCount > 6) {
            $warnings[] = ['level' => 'danger', 'message' => "⛔ {$legCount} legs terlalu banyak! Max 6 direkomendasikan.", 'factor' => 'legs'];
            $riskScore += 30;
        } elseif ($legCount > 4) {
            $warnings[] = ['level' => 'warning', 'message' => "⚠️ {$legCount} legs — risk meningkat. Pertimbangkan kurangi.", 'factor' => 'legs'];
            $riskScore += 15;
        }

        // 2. Low confidence picks
        $lowConfPicks = [];
        $highRiskPicks = [];
        $totalConfidence = 0;

        foreach ($selections as $sel) {
            $pred = Prediction::find($sel['prediction_id'] ?? 0);
            if (!$pred) continue;

            $prob = $this->getProbabilityForPick($pred, $sel['bet_type'], $sel['bet_pick']);
            $totalConfidence += ($pred->confidence_score ?? 50);

            if ($prob < 45) {
                $fixture = $pred->fixture;
                $match = ($fixture->homeTeam->name ?? '') . ' vs ' . ($fixture->awayTeam->name ?? '');
                $lowConfPicks[] = $match;
                $riskScore += 10;
            }

            if ($pred->risk_level === 'high') {
                $fixture = $pred->fixture;
                $highRiskPicks[] = ($fixture->homeTeam->name ?? '') . ' vs ' . ($fixture->awayTeam->name ?? '');
                $riskScore += 15;
            }
        }

        if (!empty($lowConfPicks)) {
            $warnings[] = ['level' => 'warning', 'message' => '⚠️ Pick berikut punya probability rendah (<45%): ' . implode(', ', array_slice($lowConfPicks, 0, 3)), 'factor' => 'probability'];
        }

        if (!empty($highRiskPicks)) {
            $warnings[] = ['level' => 'danger', 'message' => '🔴 Pick high-risk: ' . implode(', ', array_slice($highRiskPicks, 0, 3)), 'factor' => 'risk'];
        }

        // 3. Combined probability
        $combinedProb = 1;
        foreach ($selections as $sel) {
            $pred = Prediction::find($sel['prediction_id'] ?? 0);
            if (!$pred) continue;
            $prob = $this->getProbabilityForPick($pred, $sel['bet_type'], $sel['bet_pick']);
            $combinedProb *= ($prob / 100);
        }
        $combinedProb *= 100;

        if ($combinedProb < 5) {
            $warnings[] = ['level' => 'danger', 'message' => "⛔ Combined probability hanya " . number_format($combinedProb, 1) . "% — sangat berisiko!", 'factor' => 'combined'];
            $riskScore += 25;
        } elseif ($combinedProb < 15) {
            $warnings[] = ['level' => 'warning', 'message' => "⚠️ Combined probability " . number_format($combinedProb, 1) . "% — cukup berisiko", 'factor' => 'combined'];
            $riskScore += 10;
        }

        // 4. Average confidence
        $avgConfidence = $legCount > 0 ? $totalConfidence / $legCount : 0;
        if ($avgConfidence < 45) {
            $warnings[] = ['level' => 'warning', 'message' => '⚠️ Rata-rata confidence score rendah (' . round($avgConfidence) . '/100)', 'factor' => 'confidence'];
            $riskScore += 10;
        }

        // Risk level
        $riskScore = min(100, $riskScore);
        $riskLevel = $riskScore >= 60 ? 'high' : ($riskScore >= 30 ? 'medium' : 'low');

        // Recommendation
        $recommendation = match(true) {
            $riskScore >= 60 => '🔴 Parlay ini sangat berisiko. Pertimbangkan ulang atau kurangi legs.',
            $riskScore >= 30 => '🟡 Risk moderate. Pastikan lu yakin dengan setiap pick.',
            default => '🟢 Parlay ini relatif aman. Good to go!',
        };

        return [
            'risk_score' => $riskScore,
            'risk_level' => $riskLevel,
            'warnings' => $warnings,
            'recommendation' => $recommendation,
            'combined_prob' => round($combinedProb, 1),
            'avg_confidence' => round($avgConfidence),
        ];
    }

    /**
     * Update parlay status based on match results
     */
    public function updateParlayResults(Parlay $parlay): void
    {
        $allDone = true;
        $legsWon = 0;
        $anyLost = false;

        foreach ($parlay->items as $item) {
            $fixture = $item->fixture;
            if ($fixture->status !== 'FT') {
                $allDone = false;
                continue;
            }

            $won = $this->checkItemResult($item, $fixture);
            $item->update(['status' => $won ? 'won' : 'lost']);

            if ($won) $legsWon++;
            else $anyLost = true;
        }

        $parlay->legs_won = $legsWon;

        if ($allDone) {
            $parlay->status = $anyLost ? 'lost' : 'won';
        } elseif ($anyLost) {
            $parlay->status = 'lost';
        }

        $parlay->save();
    }

    /**
     * Update ALL pending parlays
     */
    public function updateAllParlayResults(): int
    {
        $pendingParlays = Parlay::where('status', 'pending')
            ->with(['items.fixture'])
            ->get();

        $count = 0;
        foreach ($pendingParlays as $parlay) {
            $this->updateParlayResults($parlay);
            $count++;
        }

        return $count;
    }

    // ========================================================================
    // Phase 3: Smart Helper Methods
    // ========================================================================

    protected function buildRecommendation(string $name, string $desc, Collection $picks, string $betType, string $type, string $betPick = null): array
    {
        $formattedPicks = $picks->map(fn($p) => $this->formatPickPremium($p, $betType, $betPick))->values()->toArray();

        $combinedProb = $picks->reduce(function ($carry, $p) use ($betType, $betPick) {
            if ($betType === 'over_under') {
                $prob = match($betPick) {
                    'over_25' => $p->over_25_prob,
                    'under_25' => 100 - $p->over_25_prob,
                    default => $this->getMaxProb($p),
                };
            } else {
                $prob = $this->getMaxProb($p);
            }
            return $carry * ($prob / 100);
        }, 1) * 100;

        $avgConfidence = $picks->avg('confidence_score') ?? 0;

        return [
            'name' => $name,
            'description' => $desc,
            'picks' => $formattedPicks,
            'combined_prob' => round($combinedProb, 1),
            'avg_confidence' => round($avgConfidence),
            'legs_count' => $picks->count(),
            'type' => $type,
        ];
    }

    protected function formatPickPremium(Prediction $prediction, string $betType, string $betPick = null): array
    {
        $fixture = $prediction->fixture;

        if ($betType === '1x2' && !$betPick) {
            $betPick = strtolower($prediction->predicted_outcome);
        }

        $probability = $this->getProbabilityForPick($prediction, $betType, $betPick);

        return [
            'prediction_id' => $prediction->id,
            'fixture_id' => $fixture->id,
            'match' => ($fixture->homeTeam->name ?? '') . ' vs ' . ($fixture->awayTeam->name ?? ''),
            'league' => $fixture->league->name ?? '',
            'date' => $fixture->match_date->format('d/m H:i'),
            'bet_type' => $betType,
            'bet_pick' => $betPick,
            'bet_label' => $this->getBetLabel($betType, $betPick),
            'probability' => round($probability, 1),
            'odds' => $this->probabilityToOdds($probability),
            'confidence' => $prediction->confidence,
            // Premium fields
            'confidence_score' => $prediction->confidence_score ?? 0,
            'confidence_grade' => $prediction->confidence_grade,
            'confidence_color' => $prediction->confidence_color,
            'xg_home' => $prediction->xg_home,
            'xg_away' => $prediction->xg_away,
            'home_strength' => $prediction->home_strength,
            'away_strength' => $prediction->away_strength,
            'risk_level' => $prediction->risk_level,
        ];
    }

    /**
     * Calculate safety score for a combo of picks (higher = safer)
     */
    protected function calculateSafetyScore(array $picks): float
    {
        $score = 0;

        foreach ($picks as $p) {
            // Confidence weight (max 30 per pick)
            $score += min(30, ($p->confidence_score ?? 50) * 0.35);

            // Probability weight (max 20 per pick)
            $maxProb = $this->getMaxProb($p);
            $score += $maxProb * 0.25;

            // Low risk bonus
            if ($p->risk_level === 'low') $score += 10;
            elseif ($p->risk_level === 'medium') $score += 5;

            // Strength difference bonus (dominant team)
            $strengthDiff = abs(($p->home_strength ?? 50) - ($p->away_strength ?? 50));
            if ($strengthDiff >= 15) $score += 8;
        }

        // Fewer legs = safer
        $legPenalty = max(0, (count($picks) - 2) * 10);
        $score -= $legPenalty;

        return max(0, $score);
    }

    // ========================================================================
    // Helper Methods
    // ========================================================================

    protected function getProbabilityForPick(Prediction $prediction, string $betType, string $betPick): float
    {
        return match($betType) {
            '1x2' => match($betPick) {
                'home' => $prediction->home_win_prob,
                'draw' => $prediction->draw_prob,
                'away' => $prediction->away_win_prob,
                default => 0,
            },
            'over_under' => match($betPick) {
                'over_15' => $prediction->over_15_prob,
                'over_25' => $prediction->over_25_prob,
                'over_35' => $prediction->over_35_prob,
                'under_15' => 100 - $prediction->over_15_prob,
                'under_25' => 100 - $prediction->over_25_prob,
                'under_35' => 100 - $prediction->over_35_prob,
                default => 0,
            },
            'btts' => match($betPick) {
                'yes' => $prediction->btts_prob,
                'no' => 100 - $prediction->btts_prob,
                default => 0,
            },
            default => 0,
        };
    }

    protected function probabilityToOdds(float $probability): float
    {
        if ($probability <= 0) return 100;
        return round(100 / $probability, 2);
    }

    protected function calculateParlayConfidence(float $probability, int $legs): int
    {
        if ($probability >= 40 && $legs <= 3) return 5;
        if ($probability >= 25 && $legs <= 4) return 4;
        if ($probability >= 15) return 3;
        if ($probability >= 8) return 2;
        return 1;
    }

    protected function calculateParlayRisk(int $legs, float $probability): string
    {
        if ($legs <= 2 && $probability >= 30) return 'low';
        if ($legs <= 3 && $probability >= 20) return 'low';
        if ($legs <= 4 && $probability >= 10) return 'medium';
        if ($legs <= 5) return 'medium';
        return 'high';
    }

    protected function formatPick(Prediction $prediction, string $betType, string $betPick = null): array
    {
        return $this->formatPickPremium($prediction, $betType, $betPick);
    }

    protected function getMaxProb(Prediction $prediction): float
    {
        return max($prediction->home_win_prob, $prediction->draw_prob, $prediction->away_win_prob);
    }

    protected function getBetLabel(string $betType, string $betPick): string
    {
        return match($betType) {
            '1x2' => match($betPick) {
                'home' => 'Home Win',
                'draw' => 'Draw',
                'away' => 'Away Win',
                default => $betPick,
            },
            'over_under' => match($betPick) {
                'over_15' => 'Over 1.5',
                'over_25' => 'Over 2.5',
                'over_35' => 'Over 3.5',
                'under_15' => 'Under 1.5',
                'under_25' => 'Under 2.5',
                'under_35' => 'Under 3.5',
                default => $betPick,
            },
            'btts' => $betPick === 'yes' ? 'BTTS Yes' : 'BTTS No',
            default => $betPick,
        };
    }

    protected function checkItemResult(ParlayItem $item, Fixture $fixture): bool
    {
        $result = $fixture->result;
        $totalGoals = $fixture->total_goals;

        return match($item->bet_type) {
            '1x2' => match($item->bet_pick) {
                'home' => $result === 'HOME',
                'draw' => $result === 'DRAW',
                'away' => $result === 'AWAY',
                default => false,
            },
            'over_under' => match($item->bet_pick) {
                'over_15' => $totalGoals > 1,
                'over_25' => $totalGoals > 2,
                'over_35' => $totalGoals > 3,
                'under_15' => $totalGoals < 2,
                'under_25' => $totalGoals < 3,
                'under_35' => $totalGoals < 4,
                default => false,
            },
            'btts' => match($item->bet_pick) {
                'yes' => $fixture->home_goals > 0 && $fixture->away_goals > 0,
                'no' => $fixture->home_goals == 0 || $fixture->away_goals == 0,
                default => false,
            },
            default => false,
        };
    }
}
