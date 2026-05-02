<?php

namespace App\Services;

use App\Models\Fixture;
use App\Models\Prediction;
use App\Models\Team;
use App\Models\Standing;
use App\Services\GeminiService;
use Illuminate\Support\Facades\Log;

class PredictionEngine
{
    // Weight factors for composite prediction
    const WEIGHT_POISSON = 0.20;
    const WEIGHT_ELO = 0.15;
    const WEIGHT_FORM = 0.15;
    const WEIGHT_H2H = 0.10;
    const WEIGHT_HOME_AWAY = 0.10;
    const WEIGHT_API = 0.30; // API-Football's own prediction
    const WEIGHT_GEMINI = 0.20; // Gemini AI analysis

    // Default league averages
    const DEFAULT_LEAGUE_AVG_GOALS = 2.65;

    // ELO constants
    const ELO_K_FACTOR = 32;
    const ELO_BASE = 10;
    const ELO_SPREAD = 400;

    protected ApiFootballService $apiService;
    protected GeminiService $geminiService;

    public function __construct(ApiFootballService $apiService, GeminiService $geminiService)
    {
        $this->apiService = $apiService;
        $this->geminiService = $geminiService;
    }

    /**
     * Generate prediction for a fixture
     */
    public function predict(Fixture $fixture): ?Prediction
    {
        $homeTeam = $fixture->homeTeam;
        $awayTeam = $fixture->awayTeam;

        if (!$homeTeam || !$awayTeam) return null;

        // 0. Try API-Football's prediction first
        $apiPrediction = $this->fetchApiPrediction($fixture);

        // 1. Poisson Distribution Analysis
        $poissonData = $this->poissonAnalysis($fixture, $homeTeam, $awayTeam);

        // 2. ELO Rating Analysis
        $eloData = $this->eloAnalysis($homeTeam, $awayTeam);

        // 3. Form Analysis
        $formData = $this->formAnalysis($homeTeam, $awayTeam, $fixture);

        // 4. Head-to-Head Analysis
        $h2hData = $this->h2hAnalysis($homeTeam, $awayTeam);

        // 5. Home/Away Advantage Analysis
        $homeAwayData = $this->homeAwayAnalysis($fixture, $homeTeam, $awayTeam);

        // 6. Gemini AI Analysis (if available)
        $geminiData = $this->geminiAnalysis($fixture, $homeTeam, $awayTeam, $formData, $h2hData, $apiPrediction);

        // === PHASE 1: Premium Engine ===

        // 7. xG (Expected Goals) Analysis
        $xgData = $this->calculateXg($homeTeam, $awayTeam, $poissonData, $apiPrediction);

        // 8. Goal Trend Analysis
        $goalTrend = $this->goalTrendAnalysis($homeTeam, $awayTeam);

        // 9. Match Strength Scores (0-100)
        $strengthScores = $this->calculateStrengthScores(
            $homeTeam, $awayTeam, $poissonData, $eloData, $formData, $apiPrediction
        );

        // Composite: Combine all analyses
        $composite = $this->compositeScore($poissonData, $eloData, $formData, $h2hData, $homeAwayData, $apiPrediction, $geminiData);

        // Calculate over/under & BTTS probabilities
        $ouBtts = $this->calculateOuBtts($poissonData, $apiPrediction, $geminiData);

        // Determine predicted outcome
        $predictedOutcome = $this->determinePredictedOutcome($composite);

        // Determine predicted score
        $predictedScore = $this->determinePredictedScore($poissonData, $apiPrediction, $geminiData);

        // Calculate confidence (legacy 1-5)
        $confidence = $this->calculateConfidence($composite, $predictedOutcome);

        // 10. Premium Confidence Score (0-100) + breakdown
        $confidenceData = $this->calculateConfidenceScore(
            $composite, $predictedOutcome, $poissonData, $eloData, $formData, $h2hData, $apiPrediction, $geminiData
        );

        // Calculate risk level
        $riskLevel = $this->calculateRiskLevel($confidence, $composite);

        // Calculate top 5 correct scores
        $correctScores = $this->topCorrectScores($poissonData, 5);

        // Build prediction data
        $predictionData = [
            'home_win_prob' => round($composite['home'] * 100, 1),
            'draw_prob' => round($composite['draw'] * 100, 1),
            'away_win_prob' => round($composite['away'] * 100, 1),
            'over_15_prob' => round($ouBtts['over_15'] * 100, 1),
            'over_25_prob' => round($ouBtts['over_25'] * 100, 1),
            'over_35_prob' => round($ouBtts['over_35'] * 100, 1),
            'btts_prob' => round($ouBtts['btts'] * 100, 1),
            'predicted_outcome' => $predictedOutcome,
            'predicted_score' => $predictedScore,
            'confidence' => $confidence,
            'risk_level' => $riskLevel,
            'poisson_data' => $poissonData,
            'elo_data' => $eloData,
            'form_data' => $formData,
            'h2h_data' => $h2hData,
            'correct_scores' => $correctScores,
            // Phase 1: Premium fields
            'xg_home' => $xgData['home'],
            'xg_away' => $xgData['away'],
            'home_strength' => $strengthScores['home_overall'],
            'away_strength' => $strengthScores['away_overall'],
            'home_attack_score' => $strengthScores['home_attack'],
            'home_defense_score' => $strengthScores['home_defense'],
            'away_attack_score' => $strengthScores['away_attack'],
            'away_defense_score' => $strengthScores['away_defense'],
            'confidence_score' => $confidenceData['score'],
            'confidence_breakdown' => $confidenceData['breakdown'],
            'home_goal_trend' => $goalTrend['home_goals'],
            'away_goal_trend' => $goalTrend['away_goals'],
            'home_clean_sheet_rate' => $goalTrend['home_clean_sheet_rate'],
            'away_clean_sheet_rate' => $goalTrend['away_clean_sheet_rate'],
            'home_over25_rate' => $goalTrend['home_over25_rate'],
            'away_over25_rate' => $goalTrend['away_over25_rate'],
        ];

        // Store Gemini AI data if available
        if ($geminiData) {
            $predictionData['ai_analysis'] = $geminiData['analysis'] ?? null;
            $predictionData['ai_key_factors'] = $geminiData['key_factors'] ?? [];
        }

        $prediction = Prediction::updateOrCreate(
            ['fixture_id' => $fixture->id],
            $predictionData
        );

        return $prediction;
    }

    /**
     * Fetch prediction data from API-Football
     */
    protected function fetchApiPrediction(Fixture $fixture): ?array
    {
        $apiData = $this->apiService->getPredictions($fixture->api_id);

        if (!$apiData) return null;

        $predictions = $apiData['predictions'] ?? [];
        $teams = $apiData['teams'] ?? [];
        $comparison = $apiData['comparison'] ?? [];
        $h2h = $apiData['h2h'] ?? [];

        // Parse percentage predictions: "56.5%" -> 0.565
        $homePercent = $this->parsePercent($predictions['percent']['home'] ?? '33%');
        $drawPercent = $this->parsePercent($predictions['percent']['draw'] ?? '33%');
        $awayPercent = $this->parsePercent($predictions['percent']['away'] ?? '33%');

        // Parse goals comparison for O/U
        $homeGoalsAvg = floatval($comparison['goals_h2h']['home'] ?? '1.3');
        $awayGoalsAvg = floatval($comparison['goals_h2h']['away'] ?? '1.3');

        // Parse attack/defense strength percentages
        $homeAttack = $this->parsePercent($comparison['att']['home'] ?? '50%');
        $awayAttack = $this->parsePercent($comparison['att']['away'] ?? '50%');
        $homeDefense = $this->parsePercent($comparison['def']['home'] ?? '50%');
        $awayDefense = $this->parsePercent($comparison['def']['away'] ?? '50%');

        // Winner advice
        $winner = $predictions['winner']['name'] ?? null;
        $advice = $predictions['advice'] ?? null;

        // Form from API
        $homeForm = $teams['home']['league']['form'] ?? '';
        $awayForm = $teams['away']['league']['form'] ?? '';

        // Goals from API (expected goals)
        $homeGoals = floatval($teams['home']['league']['goals']['for']['average']['total'] ?? 1.3);
        $awayGoals = floatval($teams['away']['league']['goals']['for']['average']['total'] ?? 1.1);
        $homeGoalsAgainst = floatval($teams['home']['league']['goals']['against']['average']['total'] ?? 1.1);
        $awayGoalsAgainst = floatval($teams['away']['league']['goals']['against']['average']['total'] ?? 1.3);

        return [
            'home_win' => $homePercent,
            'draw' => $drawPercent,
            'away_win' => $awayPercent,
            'winner' => $winner,
            'advice' => $advice,
            'home_attack' => $homeAttack,
            'away_attack' => $awayAttack,
            'home_defense' => $homeDefense,
            'away_defense' => $awayDefense,
            'home_goals_avg' => $homeGoals,
            'away_goals_avg' => $awayGoals,
            'home_goals_against_avg' => $homeGoalsAgainst,
            'away_goals_against_avg' => $awayGoalsAgainst,
            'home_form' => $homeForm,
            'away_form' => $awayForm,
            'total_goals_avg' => $homeGoalsAvg + $awayGoalsAvg,
            'h2h_count' => count($h2h),
        ];
    }

    /**
     * Poisson Distribution Analysis - enhanced with API data
     */
    protected function poissonAnalysis(Fixture $fixture, Team $homeTeam, Team $awayTeam): array
    {
        $leagueAvgHome = self::DEFAULT_LEAGUE_AVG_GOALS / 2 * 1.15;
        $leagueAvgAway = self::DEFAULT_LEAGUE_AVG_GOALS / 2 * 0.85;

        // Try to get goals from standings first
        $homeStanding = $this->getTeamStanding($homeTeam, $fixture->league_id);
        $awayStanding = $this->getTeamStanding($awayTeam, $fixture->league_id);

        // Calculate attack and defense strength from standings or recent matches
        if ($homeStanding && $homeStanding->played > 0) {
            $homeAvgScored = $homeStanding->goals_for / $homeStanding->played;
            $homeAvgConceded = $homeStanding->goals_against / $homeStanding->played;
        } else {
            $homeRecent = $this->getTeamRecentFinished($homeTeam, 10);
            $homeAvgScored = $this->calcAvgScored($homeTeam, $homeRecent);
            $homeAvgConceded = $this->calcAvgConceded($homeTeam, $homeRecent);
        }

        if ($awayStanding && $awayStanding->played > 0) {
            $awayAvgScored = $awayStanding->goals_for / $awayStanding->played;
            $awayAvgConceded = $awayStanding->goals_against / $awayStanding->played;
        } else {
            $awayRecent = $this->getTeamRecentFinished($awayTeam, 10);
            $awayAvgScored = $this->calcAvgScored($awayTeam, $awayRecent);
            $awayAvgConceded = $this->calcAvgConceded($awayTeam, $awayRecent);
        }

        // Normalize to attack/defense strength ratios
        $leagueAvgGoalsPerTeam = self::DEFAULT_LEAGUE_AVG_GOALS / 2;
        $homeAttack = $leagueAvgGoalsPerTeam > 0 ? max(0.4, $homeAvgScored / $leagueAvgGoalsPerTeam) : 1.0;
        $homeDefense = $leagueAvgGoalsPerTeam > 0 ? max(0.4, $homeAvgConceded / $leagueAvgGoalsPerTeam) : 1.0;
        $awayAttack = $leagueAvgGoalsPerTeam > 0 ? max(0.4, $awayAvgScored / $leagueAvgGoalsPerTeam) : 1.0;
        $awayDefense = $leagueAvgGoalsPerTeam > 0 ? max(0.4, $awayAvgConceded / $leagueAvgGoalsPerTeam) : 1.0;

        // Expected goals (lambda) — cross-team calculation
        $homeLambda = max(0.4, $homeAttack * $awayDefense * $leagueAvgHome);
        $awayLambda = max(0.3, $awayAttack * $homeDefense * $leagueAvgAway);

        // Calculate match outcome probabilities using Poisson
        $homeWin = 0;
        $draw = 0;
        $awayWin = 0;
        $scoreMatrix = [];

        for ($i = 0; $i <= 6; $i++) {
            for ($j = 0; $j <= 6; $j++) {
                $prob = $this->poissonProbability($i, $homeLambda) *
                        $this->poissonProbability($j, $awayLambda);

                $scoreMatrix["$i-$j"] = $prob;

                if ($i > $j) $homeWin += $prob;
                elseif ($i == $j) $draw += $prob;
                else $awayWin += $prob;
            }
        }

        // Normalize
        $total = $homeWin + $draw + $awayWin;
        if ($total > 0) {
            $homeWin /= $total;
            $draw /= $total;
            $awayWin /= $total;
        }

        return [
            'home_lambda' => round($homeLambda, 2),
            'away_lambda' => round($awayLambda, 2),
            'home_attack' => round($homeAttack, 3),
            'home_defense' => round($homeDefense, 3),
            'away_attack' => round($awayAttack, 3),
            'away_defense' => round($awayDefense, 3),
            'home_win' => round($homeWin, 4),
            'draw' => round($draw, 4),
            'away_win' => round($awayWin, 4),
            'score_matrix' => $scoreMatrix,
            'data_source' => ($homeStanding || $awayStanding) ? 'standings' : 'recent_matches',
        ];
    }

    /**
     * ELO Rating Analysis
     */
    protected function eloAnalysis(Team $homeTeam, Team $awayTeam): array
    {
        $homeElo = $homeTeam->elo_rating;
        $awayElo = $awayTeam->elo_rating;

        // Expected score with home advantage (+65 ELO points for home)
        $homeExpected = $this->eloExpectedScore($homeElo + 65, $awayElo);
        $awayExpected = 1 - $homeExpected;

        // Convert to 1X2 probabilities
        $ratingDiff = abs(($homeElo + 65) - $awayElo);
        $drawProb = max(0.15, 0.30 - ($ratingDiff / 2000));

        $homeWin = $homeExpected * (1 - $drawProb);
        $awayWin = $awayExpected * (1 - $drawProb);

        return [
            'home_elo' => $homeElo,
            'away_elo' => $awayElo,
            'home_expected' => round($homeExpected, 4),
            'away_expected' => round($awayExpected, 4),
            'home_win' => round($homeWin, 4),
            'draw' => round($drawProb, 4),
            'away_win' => round($awayWin, 4),
            'rating_diff' => $ratingDiff,
        ];
    }

    /**
     * Form Analysis — uses standings data + recent matches
     */
    protected function formAnalysis(Team $homeTeam, Team $awayTeam, Fixture $fixture): array
    {
        $homeStanding = $this->getTeamStanding($homeTeam, $fixture->league_id);
        $awayStanding = $this->getTeamStanding($awayTeam, $fixture->league_id);

        // If we have standings, derive form from there
        if ($homeStanding && $awayStanding && $homeStanding->played > 5 && $awayStanding->played > 5) {
            $homeWinRate = $homeStanding->win / $homeStanding->played;
            $homeDrawRate = $homeStanding->draw / $homeStanding->played;
            $homeLoseRate = $homeStanding->lose / $homeStanding->played;
            $homeGpg = $homeStanding->goals_for / $homeStanding->played;

            $awayWinRate = $awayStanding->win / $awayStanding->played;
            $awayDrawRate = $awayStanding->draw / $awayStanding->played;
            $awayLoseRate = $awayStanding->lose / $awayStanding->played;
            $awayGpg = $awayStanding->goals_for / $awayStanding->played;

            // Strength scoring: win rate × 0.5 + draw rate × 0.2 + goals/game × 0.3  
            $homeStrength = ($homeWinRate * 0.5) + ($homeDrawRate * 0.2) + (min($homeGpg, 3) / 3 * 0.3);
            $awayStrength = ($awayWinRate * 0.5) + ($awayDrawRate * 0.2) + (min($awayGpg, 3) / 3 * 0.3);

            // Also factor in league position
            $totalTeams = Standing::where('league_id', $fixture->league_id)->count() ?: 20;
            $homePositionFactor = 1 - (($homeStanding->rank - 1) / $totalTeams);
            $awayPositionFactor = 1 - (($awayStanding->rank - 1) / $totalTeams);

            $homeStrength = ($homeStrength * 0.6) + ($homePositionFactor * 0.4);
            $awayStrength = ($awayStrength * 0.6) + ($awayPositionFactor * 0.4);

            $formSource = 'standings';
        } else {
            // Fallback to recent match analysis
            $homeForm = $this->analyzeTeamForm($homeTeam, 5);
            $awayForm = $this->analyzeTeamForm($awayTeam, 5);

            $homeStrength = ($homeForm['win_rate'] * 0.5) + ($homeForm['draw_rate'] * 0.2) + (min($homeForm['goals_scored_avg'], 3) / 3 * 0.3);
            $awayStrength = ($awayForm['win_rate'] * 0.5) + ($awayForm['draw_rate'] * 0.2) + (min($awayForm['goals_scored_avg'], 3) / 3 * 0.3);

            // If no data at all, use slight randomization so predictions differ
            if ($homeForm['matches'] == 0 && $awayForm['matches'] == 0) {
                // Use team name hash for deterministic but varied results
                $homeHash = crc32($homeTeam->name) % 100;
                $awayHash = crc32($awayTeam->name) % 100;
                $homeStrength = 0.3 + ($homeHash / 200);
                $awayStrength = 0.3 + ($awayHash / 200);
            }

            $formSource = 'recent_matches';
        }

        $total = $homeStrength + $awayStrength;
        if ($total == 0) $total = 1;

        $homeNorm = $homeStrength / $total;
        $awayNorm = $awayStrength / $total;

        $drawProb = max(0.15, 0.30 - abs($homeNorm - $awayNorm) * 0.5);

        $homeWin = $homeNorm * (1 - $drawProb);
        $awayWin = $awayNorm * (1 - $drawProb);

        return [
            'home_strength' => round($homeStrength, 3),
            'away_strength' => round($awayStrength, 3),
            'home_rank' => $homeStanding->rank ?? null,
            'away_rank' => $awayStanding->rank ?? null,
            'home_form_string' => $homeStanding->form ?? '',
            'away_form_string' => $awayStanding->form ?? '',
            'data_source' => $formSource,
            'home_win' => round($homeWin, 4),
            'draw' => round($drawProb, 4),
            'away_win' => round($awayWin, 4),
        ];
    }

    /**
     * Head to Head Analysis
     */
    protected function h2hAnalysis(Team $homeTeam, Team $awayTeam): array
    {
        $h2hFixtures = Fixture::where('status', 'FT')
            ->where(function ($q) use ($homeTeam, $awayTeam) {
                $q->where(function ($q2) use ($homeTeam, $awayTeam) {
                    $q2->where('home_team_id', $homeTeam->id)
                       ->where('away_team_id', $awayTeam->id);
                })->orWhere(function ($q2) use ($homeTeam, $awayTeam) {
                    $q2->where('home_team_id', $awayTeam->id)
                       ->where('away_team_id', $homeTeam->id);
                });
            })
            ->orderBy('match_date', 'desc')
            ->take(10)
            ->get();

        $homeWins = 0;
        $draws = 0;
        $awayWins = 0;

        foreach ($h2hFixtures as $match) {
            $isHomeTeamHome = $match->home_team_id === $homeTeam->id;

            if ($match->home_goals > $match->away_goals) {
                if ($isHomeTeamHome) $homeWins++;
                else $awayWins++;
            } elseif ($match->home_goals < $match->away_goals) {
                if ($isHomeTeamHome) $awayWins++;
                else $homeWins++;
            } else {
                $draws++;
            }
        }

        $total = count($h2hFixtures);
        if ($total == 0) {
            // No H2H data — return neutral with slight home bias
            return [
                'matches' => [],
                'home_wins' => 0,
                'draws' => 0,
                'away_wins' => 0,
                'total' => 0,
                'home_win' => 0.42,
                'draw' => 0.26,
                'away_win' => 0.32,
            ];
        }

        $homeWinProb = $homeWins / $total;
        $drawProb = $draws / $total;
        $awayWinProb = $awayWins / $total;

        // Smooth with prior
        $homeWinProb = ($homeWinProb * 0.7) + (0.42 * 0.3);
        $drawProb = ($drawProb * 0.7) + (0.26 * 0.3);
        $awayWinProb = ($awayWinProb * 0.7) + (0.32 * 0.3);

        $sumProb = $homeWinProb + $drawProb + $awayWinProb;
        $homeWinProb /= $sumProb;
        $drawProb /= $sumProb;
        $awayWinProb /= $sumProb;

        return [
            'home_wins' => $homeWins,
            'draws' => $draws,
            'away_wins' => $awayWins,
            'total' => $total,
            'home_win' => round($homeWinProb, 4),
            'draw' => round($drawProb, 4),
            'away_win' => round($awayWinProb, 4),
        ];
    }

    /**
     * Home/Away Advantage Analysis
     */
    protected function homeAwayAnalysis(Fixture $fixture, Team $homeTeam, Team $awayTeam): array
    {
        $homeRecord = Fixture::where('home_team_id', $homeTeam->id)
            ->where('status', 'FT')
            ->orderBy('match_date', 'desc')
            ->take(10)
            ->get();

        $awayRecord = Fixture::where('away_team_id', $awayTeam->id)
            ->where('status', 'FT')
            ->orderBy('match_date', 'desc')
            ->take(10)
            ->get();

        $homeWins = $homeRecord->filter(fn($m) => $m->home_goals > $m->away_goals)->count();
        $awayWins = $awayRecord->filter(fn($m) => $m->away_goals > $m->home_goals)->count();

        $homeTotal = $homeRecord->count() ?: 1;
        $awayTotal = $awayRecord->count() ?: 1;

        $homeWinRate = $homeWins / $homeTotal;
        $awayWinRate = $awayWins / $awayTotal;

        // If no data, use default home advantage
        if ($homeRecord->isEmpty() && $awayRecord->isEmpty()) {
            return [
                'home_record' => ['W' => 0, 'D' => 0, 'L' => 0],
                'away_record' => ['W' => 0, 'D' => 0, 'L' => 0],
                'home_win' => 0.45,
                'draw' => 0.25,
                'away_win' => 0.30,
            ];
        }

        $homeAdvantage = $homeWinRate * 0.6 + (1 - $awayWinRate) * 0.4;
        $awayAdvantage = $awayWinRate * 0.6 + (1 - $homeWinRate) * 0.4;

        $total = $homeAdvantage + $awayAdvantage;
        if ($total == 0) $total = 1;

        $drawProb = max(0.15, 0.28 - abs($homeAdvantage - $awayAdvantage) / $total * 0.4);

        $homeWinProb = ($homeAdvantage / $total) * (1 - $drawProb);
        $awayWinProb = ($awayAdvantage / $total) * (1 - $drawProb);

        return [
            'home_record' => [
                'W' => $homeWins,
                'D' => $homeRecord->filter(fn($m) => $m->home_goals == $m->away_goals)->count(),
                'L' => $homeRecord->filter(fn($m) => $m->home_goals < $m->away_goals)->count(),
            ],
            'away_record' => [
                'W' => $awayWins,
                'D' => $awayRecord->filter(fn($m) => $m->away_goals == $m->home_goals)->count(),
                'L' => $awayRecord->filter(fn($m) => $m->away_goals < $m->home_goals)->count(),
            ],
            'home_win' => round($homeWinProb, 4),
            'draw' => round($drawProb, 4),
            'away_win' => round($awayWinProb, 4),
        ];
    }

    /**
     * Composite Score - Combine all analyses with weights
     * Now includes API prediction as a major factor
     */
    /**
     * Gemini AI Analysis
     */
    protected function geminiAnalysis(Fixture $fixture, Team $homeTeam, Team $awayTeam, array $formData, array $h2hData, ?array $apiPred): ?array
    {
        if (!$this->geminiService->isAvailable()) return null;

        try {
            $matchData = [
                'home_team' => $homeTeam->name,
                'away_team' => $awayTeam->name,
                'league' => $fixture->league->name ?? 'Unknown',
                'date' => $fixture->match_date ? $fixture->match_date->format('d/m/Y H:i') : '',
                'home_form' => $formData['home_form_string'] ?? 'N/A',
                'away_form' => $formData['away_form_string'] ?? 'N/A',
                'home_position' => $formData['home_rank'] ?? '?',
                'away_position' => $formData['away_rank'] ?? '?',
                'h2h' => $h2hData['total'] > 0 
                    ? "H:{$h2hData['home_wins']} D:{$h2hData['draws']} A:{$h2hData['away_wins']} ({$h2hData['total']} matches)"
                    : 'No data',
                'home_stats' => $apiPred ? "- {$homeTeam->name} goals avg: {$apiPred['home_goals_avg']}, against: {$apiPred['home_goals_against_avg']}" : '',
                'away_stats' => $apiPred ? "- {$awayTeam->name} goals avg: {$apiPred['away_goals_avg']}, against: {$apiPred['away_goals_against_avg']}" : '',
            ];

            $result = $this->geminiService->analyzeMatch($matchData);

            if ($result) {
                Log::info("Gemini AI prediction for {$homeTeam->name} vs {$awayTeam->name}", $result);
                return [
                    'home_win' => $result['home_win_prob'] / 100,
                    'draw' => $result['draw_prob'] / 100,
                    'away_win' => $result['away_win_prob'] / 100,
                    'over_25' => $result['over_25_prob'] / 100,
                    'btts' => $result['btts_prob'] / 100,
                    'predicted_score' => $result['predicted_score'] ?? null,
                    'confidence' => $result['confidence'] ?? 3,
                    'analysis' => $result['analysis'] ?? '',
                    'key_factors' => $result['key_factors'] ?? [],
                ];
            }
        } catch (\Exception $e) {
            Log::warning("Gemini analysis failed: {$e->getMessage()}");
        }

        return null;
    }

    /**
     * Composite Score - Combine all analyses with weights
     * Includes API prediction and Gemini AI as major factors
     */
    protected function compositeScore(
        array $poisson, array $elo, array $form,
        array $h2h, array $homeAway, ?array $apiPred, ?array $geminiData = null
    ): array {
        // Determine weights based on available data sources
        if ($apiPred && $geminiData) {
            // All sources available — Gemini 20%, API 20%, rest split
            $w = ['poisson' => 0.15, 'elo' => 0.12, 'form' => 0.13, 'h2h' => 0.10, 'ha' => 0.10, 'api' => 0.20, 'gemini' => 0.20];
        } elseif ($apiPred) {
            // API only (no Gemini)
            $w = ['poisson' => 0.20, 'elo' => 0.15, 'form' => 0.15, 'h2h' => 0.10, 'ha' => 0.10, 'api' => 0.30, 'gemini' => 0];
        } elseif ($geminiData) {
            // Gemini only (no API)
            $w = ['poisson' => 0.20, 'elo' => 0.15, 'form' => 0.15, 'h2h' => 0.10, 'ha' => 0.10, 'api' => 0, 'gemini' => 0.30];
        } else {
            // No API, no Gemini
            $w = ['poisson' => 0.30, 'elo' => 0.25, 'form' => 0.20, 'h2h' => 0.15, 'ha' => 0.10, 'api' => 0, 'gemini' => 0];
        }

        $homeWin = ($poisson['home_win'] * $w['poisson'])
                 + ($elo['home_win'] * $w['elo'])
                 + ($form['home_win'] * $w['form'])
                 + ($h2h['home_win'] * $w['h2h'])
                 + ($homeAway['home_win'] * $w['ha'])
                 + (($apiPred['home_win'] ?? 0) * $w['api'])
                 + (($geminiData['home_win'] ?? 0) * $w['gemini']);

        $draw = ($poisson['draw'] * $w['poisson'])
              + ($elo['draw'] * $w['elo'])
              + ($form['draw'] * $w['form'])
              + ($h2h['draw'] * $w['h2h'])
              + ($homeAway['draw'] * $w['ha'])
              + (($apiPred['draw'] ?? 0) * $w['api'])
              + (($geminiData['draw'] ?? 0) * $w['gemini']);

        $awayWin = ($poisson['away_win'] * $w['poisson'])
                 + ($elo['away_win'] * $w['elo'])
                 + ($form['away_win'] * $w['form'])
                 + ($h2h['away_win'] * $w['h2h'])
                 + ($homeAway['away_win'] * $w['ha'])
                 + (($apiPred['away_win'] ?? 0) * $w['api'])
                 + (($geminiData['away_win'] ?? 0) * $w['gemini']);

        // Normalize
        $total = $homeWin + $draw + $awayWin;
        if ($total > 0) {
            $homeWin /= $total;
            $draw /= $total;
            $awayWin /= $total;
        }

        return [
            'home' => round($homeWin, 4),
            'draw' => round($draw, 4),
            'away' => round($awayWin, 4),
            'has_api_data' => $apiPred !== null,
            'has_gemini_data' => $geminiData !== null,
        ];
    }

    /**
     * Calculate Over/Under and BTTS - enhanced with API data
     */
    protected function calculateOuBtts(array $poissonData, ?array $apiPred, ?array $geminiData = null): array
    {
        $matrix = $poissonData['score_matrix'] ?? [];

        $over15 = 0;
        $over25 = 0;
        $over35 = 0;
        $btts = 0;

        foreach ($matrix as $score => $prob) {
            [$h, $a] = explode('-', $score);
            $totalGoals = (int)$h + (int)$a;

            if ($totalGoals > 1.5) $over15 += $prob;
            if ($totalGoals > 2.5) $over25 += $prob;
            if ($totalGoals > 3.5) $over35 += $prob;
            if ((int)$h > 0 && (int)$a > 0) $btts += $prob;
        }

        // If API has goals data, use it to adjust
        if ($apiPred && isset($apiPred['total_goals_avg'])) {
            $avgGoals = $apiPred['total_goals_avg'];
            $apiOver25 = 1 / (1 + exp(-1.5 * ($avgGoals - 2.5)));
            $over25 = ($over25 * 0.5) + ($apiOver25 * 0.5);
            $over15 = ($over15 * 0.5) + (min(0.95, $apiOver25 + 0.25) * 0.5);
            $over35 = ($over35 * 0.5) + (max(0.05, $apiOver25 - 0.20) * 0.5);
        }

        // Blend with Gemini data if available
        if ($geminiData && isset($geminiData['over_25'])) {
            $over25 = ($over25 * 0.7) + ($geminiData['over_25'] * 0.3);
            $btts = ($btts * 0.7) + (($geminiData['btts'] ?? $btts) * 0.3);
        }

        return [
            'over_15' => min(0.95, max(0.05, $over15)),
            'over_25' => min(0.95, max(0.05, $over25)),
            'over_35' => min(0.95, max(0.05, $over35)),
            'btts' => min(0.95, max(0.05, $btts)),
        ];
    }

    /**
     * Determine predicted outcome
     */
    protected function determinePredictedOutcome(array $composite): string
    {
        $max = max($composite['home'], $composite['draw'], $composite['away']);
        if ($max == $composite['home']) return 'HOME';
        if ($max == $composite['away']) return 'AWAY';
        return 'DRAW';
    }

    /**
     * Determine predicted score
     */
    protected function determinePredictedScore(array $poissonData, ?array $apiPred, ?array $geminiData = null): string
    {
        // Prefer Gemini's predicted score if available
        if ($geminiData && !empty($geminiData['predicted_score'])) {
            return $geminiData['predicted_score'];
        }

        $matrix = $poissonData['score_matrix'] ?? [];
        if (empty($matrix)) {
            if ($apiPred) {
                $h = round($apiPred['home_goals_avg'] ?? 1);
                $a = round($apiPred['away_goals_avg'] ?? 1);
                return "$h-$a";
            }
            return '1-1';
        }

        arsort($matrix);
        return array_key_first($matrix) ?: '1-1';
    }

    /**
     * Calculate confidence (1-5)
     */
    protected function calculateConfidence(array $composite, string $outcome): int
    {
        $prob = match($outcome) {
            'HOME' => $composite['home'],
            'AWAY' => $composite['away'],
            'DRAW' => $composite['draw'],
        };

        $hasApi = $composite['has_api_data'] ?? false;

        // Higher confidence when API data is available
        $bonus = $hasApi ? 0.03 : 0;

        if ($prob + $bonus >= 0.60) return 5;
        if ($prob + $bonus >= 0.50) return 4;
        if ($prob + $bonus >= 0.42) return 3;
        if ($prob + $bonus >= 0.35) return 2;
        return 1;
    }

    /**
     * Calculate risk level
     */
    protected function calculateRiskLevel(int $confidence, array $composite): string
    {
        if ($confidence >= 4) return 'low';
        if ($confidence >= 3) return 'medium';
        return 'high';
    }

    /**
     * Top N correct score predictions
     */
    protected function topCorrectScores(array $poissonData, int $n = 5): array
    {
        $matrix = $poissonData['score_matrix'] ?? [];
        arsort($matrix);
        $top = array_slice($matrix, 0, $n, true);

        $result = [];
        foreach ($top as $score => $prob) {
            $result[] = [
                'score' => $score,
                'probability' => round($prob * 100, 1),
            ];
        }
        return $result;
    }

    /**
     * Update ELO ratings after a match
     */
    public function updateEloRatings(Fixture $fixture): void
    {
        if ($fixture->status !== 'FT') return;

        $homeTeam = $fixture->homeTeam;
        $awayTeam = $fixture->awayTeam;

        $homeExpected = $this->eloExpectedScore($homeTeam->elo_rating + 65, $awayTeam->elo_rating);

        if ($fixture->home_goals > $fixture->away_goals) {
            $homeActual = 1;
            $awayActual = 0;
        } elseif ($fixture->home_goals < $fixture->away_goals) {
            $homeActual = 0;
            $awayActual = 1;
        } else {
            $homeActual = 0.5;
            $awayActual = 0.5;
        }

        $goalDiff = abs($fixture->home_goals - $fixture->away_goals);
        $goalFactor = $goalDiff <= 1 ? 1 : ($goalDiff == 2 ? 1.5 : (1.75 + ($goalDiff - 3) * 0.25));
        $kFactor = self::ELO_K_FACTOR * $goalFactor;

        $homeNewElo = round($homeTeam->elo_rating + $kFactor * ($homeActual - $homeExpected));
        $awayNewElo = round($awayTeam->elo_rating + $kFactor * ($awayActual - (1 - $homeExpected)));

        $homeTeam->update(['elo_rating' => $homeNewElo]);
        $awayTeam->update(['elo_rating' => $awayNewElo]);
    }

    // ========================================================================
    // Helper Methods
    // ========================================================================

    protected function poissonProbability(int $k, float $lambda): float
    {
        if ($lambda <= 0) return $k === 0 ? 1.0 : 0.0;
        return (exp(-$lambda) * pow($lambda, $k)) / $this->factorial($k);
    }

    protected function factorial(int $n): float
    {
        if ($n <= 1) return 1;
        $result = 1;
        for ($i = 2; $i <= $n; $i++) {
            $result *= $i;
        }
        return (float)$result;
    }

    protected function eloExpectedScore(float $ratingA, float $ratingB): float
    {
        return 1 / (1 + pow(self::ELO_BASE, ($ratingB - $ratingA) / self::ELO_SPREAD));
    }

    protected function parsePercent(string $value): float
    {
        return floatval(str_replace('%', '', $value)) / 100;
    }

    protected function getTeamStanding(Team $team, int $leagueId): ?Standing
    {
        return Standing::where('team_id', $team->id)
            ->where('league_id', $leagueId)
            ->orderBy('season', 'desc')
            ->first();
    }

    protected function getTeamRecentFinished(Team $team, int $count = 10)
    {
        return Fixture::where('status', 'FT')
            ->where(function ($q) use ($team) {
                $q->where('home_team_id', $team->id)
                  ->orWhere('away_team_id', $team->id);
            })
            ->orderBy('match_date', 'desc')
            ->take($count)
            ->get();
    }

    protected function calcAvgScored(Team $team, $fixtures): float
    {
        if ($fixtures->isEmpty()) return 1.3; // league average fallback
        $scored = 0;
        foreach ($fixtures as $f) {
            $scored += ($f->home_team_id == $team->id) ? ($f->home_goals ?? 0) : ($f->away_goals ?? 0);
        }
        return $scored / $fixtures->count();
    }

    protected function calcAvgConceded(Team $team, $fixtures): float
    {
        if ($fixtures->isEmpty()) return 1.3;
        $conceded = 0;
        foreach ($fixtures as $f) {
            $conceded += ($f->home_team_id == $team->id) ? ($f->away_goals ?? 0) : ($f->home_goals ?? 0);
        }
        return $conceded / $fixtures->count();
    }

    protected function analyzeTeamForm(Team $team, int $count = 5): array
    {
        $fixtures = $this->getTeamRecentFinished($team, $count);

        $wins = 0;
        $draws = 0;
        $losses = 0;
        $goalsScored = 0;
        $goalsConceded = 0;
        $formString = '';

        foreach ($fixtures as $fixture) {
            $isHome = $fixture->home_team_id == $team->id;
            $scored = $isHome ? ($fixture->home_goals ?? 0) : ($fixture->away_goals ?? 0);
            $conceded = $isHome ? ($fixture->away_goals ?? 0) : ($fixture->home_goals ?? 0);

            $goalsScored += $scored;
            $goalsConceded += $conceded;

            if ($scored > $conceded) {
                $wins++;
                $formString .= 'W';
            } elseif ($scored == $conceded) {
                $draws++;
                $formString .= 'D';
            } else {
                $losses++;
                $formString .= 'L';
            }
        }

        $total = $fixtures->count() ?: 1;

        return [
            'matches' => $fixtures->count(),
            'wins' => $wins,
            'draws' => $draws,
            'losses' => $losses,
            'win_rate' => round($wins / $total, 3),
            'draw_rate' => round($draws / $total, 3),
            'loss_rate' => round($losses / $total, 3),
            'goals_scored_avg' => round($goalsScored / $total, 2),
            'goals_conceded_avg' => round($goalsConceded / $total, 2),
            'form_string' => $formString,
        ];
    }

    // ========================================================================
    // PHASE 1: Premium Engine Methods
    // ========================================================================

    /**
     * Calculate Expected Goals (xG) for both teams
     */
    protected function calculateXg(Team $homeTeam, Team $awayTeam, array $poissonData, ?array $apiPred): array
    {
        // Method 1: From Poisson lambda (expected goals)
        $poissonXgHome = $poissonData['home_lambda'] ?? 1.3;
        $poissonXgAway = $poissonData['away_lambda'] ?? 1.0;

        // Method 2: From API goals averages
        if ($apiPred) {
            $apiXgHome = $apiPred['home_goals_avg'] ?? $poissonXgHome;
            $apiXgAway = $apiPred['away_goals_avg'] ?? $poissonXgAway;

            // Blend API and Poisson
            $xgHome = ($poissonXgHome * 0.4) + ($apiXgHome * 0.6);
            $xgAway = ($poissonXgAway * 0.4) + ($apiXgAway * 0.6);
        } else {
            $xgHome = $poissonXgHome;
            $xgAway = $poissonXgAway;
        }

        // Method 3: Historical average from recent matches
        $homeRecent = $this->getTeamRecentFinished($homeTeam, 10);
        $awayRecent = $this->getTeamRecentFinished($awayTeam, 10);

        if ($homeRecent->count() >= 3) {
            $histXgHome = $this->calcAvgScored($homeTeam, $homeRecent);
            $xgHome = ($xgHome * 0.6) + ($histXgHome * 0.4);
        }

        if ($awayRecent->count() >= 3) {
            $histXgAway = $this->calcAvgScored($awayTeam, $awayRecent);
            $xgAway = ($xgAway * 0.6) + ($histXgAway * 0.4);
        }

        return [
            'home' => round($xgHome, 2),
            'away' => round($xgAway, 2),
        ];
    }

    /**
     * Goal Trend Analysis — last 10 matches per team
     */
    protected function goalTrendAnalysis(Team $homeTeam, Team $awayTeam): array
    {
        $homeFixtures = $this->getTeamRecentFinished($homeTeam, 10);
        $awayFixtures = $this->getTeamRecentFinished($awayTeam, 10);

        $homeGoals = [];
        $homeCleanSheets = 0;
        $homeOver25 = 0;

        foreach ($homeFixtures as $f) {
            $isHome = $f->home_team_id == $homeTeam->id;
            $scored = $isHome ? ($f->home_goals ?? 0) : ($f->away_goals ?? 0);
            $conceded = $isHome ? ($f->away_goals ?? 0) : ($f->home_goals ?? 0);
            $homeGoals[] = $scored;
            if ($conceded == 0) $homeCleanSheets++;
            if (($f->home_goals ?? 0) + ($f->away_goals ?? 0) > 2) $homeOver25++;
        }

        $awayGoals = [];
        $awayCleanSheets = 0;
        $awayOver25 = 0;

        foreach ($awayFixtures as $f) {
            $isHome = $f->home_team_id == $awayTeam->id;
            $scored = $isHome ? ($f->home_goals ?? 0) : ($f->away_goals ?? 0);
            $conceded = $isHome ? ($f->away_goals ?? 0) : ($f->home_goals ?? 0);
            $awayGoals[] = $scored;
            if ($conceded == 0) $awayCleanSheets++;
            if (($f->home_goals ?? 0) + ($f->away_goals ?? 0) > 2) $awayOver25++;
        }

        $homeTotal = max(1, $homeFixtures->count());
        $awayTotal = max(1, $awayFixtures->count());

        return [
            'home_goals' => $homeGoals,
            'away_goals' => $awayGoals,
            'home_clean_sheet_rate' => round($homeCleanSheets / $homeTotal * 100, 1),
            'away_clean_sheet_rate' => round($awayCleanSheets / $awayTotal * 100, 1),
            'home_over25_rate' => round($homeOver25 / $homeTotal * 100, 1),
            'away_over25_rate' => round($awayOver25 / $awayTotal * 100, 1),
        ];
    }

    /**
     * Calculate Match Strength Scores (0-100) per team
     */
    protected function calculateStrengthScores(
        Team $homeTeam, Team $awayTeam,
        array $poissonData, array $eloData, array $formData, ?array $apiPred
    ): array {
        // === HOME TEAM ===
        // Attack score: based on goals scored, Poisson attack strength, API attack
        $homeAttack = 50; // base
        $homeAttack += ($poissonData['home_attack'] ?? 1.0) > 1.0 ? min(20, (($poissonData['home_attack'] - 1.0) * 40)) : max(-15, (($poissonData['home_attack'] - 1.0) * 30));
        if ($apiPred) {
            $homeAttack += (($apiPred['home_attack'] ?? 0.5) - 0.5) * 40;
        }
        // Form bonus
        $homeWinRate = $formData['home_strength'] ?? 0.5;
        $homeAttack += ($homeWinRate - 0.5) * 20;

        // Defense score: based on goals conceded, defense data
        $homeDefense = 50;
        $homeDefense += ($poissonData['home_defense'] ?? 1.0) < 1.0 ? min(20, ((1.0 - $poissonData['home_defense']) * 40)) : max(-15, ((1.0 - $poissonData['home_defense']) * 30));
        if ($apiPred) {
            $homeDefense += (($apiPred['home_defense'] ?? 0.5) - 0.5) * 40;
        }

        // ELO bonus
        $eloDiff = ($eloData['home_elo'] ?? 1500) - 1500;
        $eloBonus = min(15, max(-15, $eloDiff / 30));
        $homeAttack += $eloBonus * 0.6;
        $homeDefense += $eloBonus * 0.4;

        // === AWAY TEAM ===
        $awayAttack = 50;
        $awayAttack += ($poissonData['away_attack'] ?? 1.0) > 1.0 ? min(20, (($poissonData['away_attack'] - 1.0) * 40)) : max(-15, (($poissonData['away_attack'] - 1.0) * 30));
        if ($apiPred) {
            $awayAttack += (($apiPred['away_attack'] ?? 0.5) - 0.5) * 40;
        }
        $awayWinRate = $formData['away_strength'] ?? 0.5;
        $awayAttack += ($awayWinRate - 0.5) * 20;

        $awayDefense = 50;
        $awayDefense += ($poissonData['away_defense'] ?? 1.0) < 1.0 ? min(20, ((1.0 - $poissonData['away_defense']) * 40)) : max(-15, ((1.0 - $poissonData['away_defense']) * 30));
        if ($apiPred) {
            $awayDefense += (($apiPred['away_defense'] ?? 0.5) - 0.5) * 40;
        }

        $awayEloDiff = ($eloData['away_elo'] ?? 1500) - 1500;
        $awayEloBonus = min(15, max(-15, $awayEloDiff / 30));
        $awayAttack += $awayEloBonus * 0.6;
        $awayDefense += $awayEloBonus * 0.4;

        // Clamp all to 0-100
        $clamp = fn($v) => (int) min(100, max(0, round($v)));

        $homeAttack = $clamp($homeAttack);
        $homeDefense = $clamp($homeDefense);
        $awayAttack = $clamp($awayAttack);
        $awayDefense = $clamp($awayDefense);

        return [
            'home_attack' => $homeAttack,
            'home_defense' => $homeDefense,
            'home_overall' => $clamp(($homeAttack * 0.55) + ($homeDefense * 0.45)),
            'away_attack' => $awayAttack,
            'away_defense' => $awayDefense,
            'away_overall' => $clamp(($awayAttack * 0.55) + ($awayDefense * 0.45)),
        ];
    }

    /**
     * Premium Confidence Score (0-100) with breakdown per factor
     */
    protected function calculateConfidenceScore(
        array $composite, string $predictedOutcome,
        array $poissonData, array $eloData, array $formData, array $h2hData,
        ?array $apiPred, ?array $geminiData
    ): array {
        $prob = match($predictedOutcome) {
            'HOME' => $composite['home'],
            'AWAY' => $composite['away'],
            'DRAW' => $composite['draw'],
        };

        // Base confidence from probability (0-100)
        $baseScore = $prob * 100;

        // Factor-level confidence breakdown
        $breakdown = [];

        // Poisson confidence: how clear is the predicted outcome?
        $poissonProb = match($predictedOutcome) {
            'HOME' => $poissonData['home_win'] ?? 0.33,
            'AWAY' => $poissonData['away_win'] ?? 0.33,
            'DRAW' => $poissonData['draw'] ?? 0.33,
        };
        $breakdown['poisson'] = (int) min(100, max(0, round($poissonProb * 130)));

        // ELO confidence
        $eloProb = match($predictedOutcome) {
            'HOME' => $eloData['home_win'] ?? 0.33,
            'AWAY' => $eloData['away_win'] ?? 0.33,
            'DRAW' => $eloData['draw'] ?? 0.33,
        };
        $breakdown['elo'] = (int) min(100, max(0, round($eloProb * 130)));

        // Form confidence
        $formProb = match($predictedOutcome) {
            'HOME' => $formData['home_win'] ?? 0.33,
            'AWAY' => $formData['away_win'] ?? 0.33,
            'DRAW' => $formData['draw'] ?? 0.33,
        };
        $breakdown['form'] = (int) min(100, max(0, round($formProb * 130)));

        // H2H confidence
        $h2hProb = match($predictedOutcome) {
            'HOME' => $h2hData['home_win'] ?? 0.33,
            'AWAY' => $h2hData['away_win'] ?? 0.33,
            'DRAW' => $h2hData['draw'] ?? 0.33,
        };
        $h2hBonus = ($h2hData['total'] ?? 0) >= 3 ? 10 : 0; // More H2H data = more confidence
        $breakdown['h2h'] = (int) min(100, max(0, round($h2hProb * 120) + $h2hBonus));

        // API confidence
        if ($apiPred) {
            $apiProb = match($predictedOutcome) {
                'HOME' => $apiPred['home_win'] ?? 0.33,
                'AWAY' => $apiPred['away_win'] ?? 0.33,
                'DRAW' => $apiPred['draw'] ?? 0.33,
            };
            $breakdown['api'] = (int) min(100, max(0, round($apiProb * 130)));
        } else {
            $breakdown['api'] = 0;
        }

        // Gemini confidence
        if ($geminiData) {
            $geminiProb = match($predictedOutcome) {
                'HOME' => $geminiData['home_win'] ?? 0.33,
                'AWAY' => $geminiData['away_win'] ?? 0.33,
                'DRAW' => $geminiData['draw'] ?? 0.33,
            };
            $breakdown['gemini'] = (int) min(100, max(0, round($geminiProb * 130)));
        } else {
            $breakdown['gemini'] = 0;
        }

        // Data quality bonus
        $dataQuality = 0;
        if ($apiPred) $dataQuality += 15;
        if ($geminiData) $dataQuality += 10;
        if (($formData['data_source'] ?? '') === 'standings') $dataQuality += 10;
        if (($h2hData['total'] ?? 0) >= 3) $dataQuality += 5;
        $breakdown['data_quality'] = min(100, $dataQuality * 2.5);

        // Agreement bonus: if most factors agree, confidence goes up
        $factors = array_filter([$breakdown['poisson'], $breakdown['elo'], $breakdown['form'], $breakdown['h2h']]);
        $avgFactor = count($factors) > 0 ? array_sum($factors) / count($factors) : 50;
        $variance = 0;
        foreach ($factors as $f) {
            $variance += pow($f - $avgFactor, 2);
        }
        $variance = count($factors) > 0 ? $variance / count($factors) : 0;
        // Low variance = high agreement = confidence boost
        $agreementBonus = max(0, 15 - ($variance / 50));

        // Final score
        $score = ($baseScore * 0.6) + ($avgFactor * 0.25) + ($dataQuality * 0.15) + $agreementBonus;
        $score = (int) min(100, max(0, round($score)));

        return [
            'score' => $score,
            'breakdown' => $breakdown,
        ];
    }
}
