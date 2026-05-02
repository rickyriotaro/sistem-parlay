<?php

namespace App\Http\Controllers;

use App\Models\Prediction;
use App\Models\Fixture;
use App\Models\League;
use App\Models\Parlay;
use Illuminate\Http\Request;
use Carbon\Carbon;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Prediction::whereNotNull('is_correct')
            ->with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league']);

        if ($request->has('league_id')) {
            $query->whereHas('fixture', fn($q) => $q->where('league_id', $request->league_id));
        }

        if ($request->has('outcome')) {
            $query->where('is_correct', $request->outcome === 'correct');
        }

        $predictions = $query->orderBy('created_at', 'desc')->paginate(20);

        // === Core Stats ===
        $totalPredictions = Prediction::whereNotNull('is_correct')->count();
        $correctPredictions = Prediction::where('is_correct', true)->count();
        $winRate = $totalPredictions > 0 ? round(($correctPredictions / $totalPredictions) * 100, 1) : 0;

        // === Phase 4: Stats by Confidence Grade (new 0-100 system) ===
        $statsByGrade = [];
        foreach ([
            'S' => [85, 100],
            'A' => [70, 84],
            'B' => [55, 69],
            'C' => [40, 54],
            'D' => [0, 39],
        ] as $grade => $range) {
            $total = Prediction::whereNotNull('is_correct')
                ->whereBetween('confidence_score', $range)
                ->count();
            $correct = Prediction::where('is_correct', true)
                ->whereBetween('confidence_score', $range)
                ->count();
            $statsByGrade[$grade] = [
                'total' => $total,
                'correct' => $correct,
                'rate' => $total > 0 ? round(($correct / $total) * 100, 1) : 0,
                'range' => $range,
            ];
        }

        // === Accuracy by Bet Type ===
        $statsByBetType = [
            '1x2' => $this->calcBetTypeAccuracy('is_correct'),
            'over_25' => $this->calcOverUnderAccuracy(2.5),
            'btts' => $this->calcBttsAccuracy(),
        ];

        // === Stats by League ===
        $statsByLeague = Prediction::whereNotNull('is_correct')
            ->selectRaw('
                (SELECT league_id FROM fixtures WHERE fixtures.id = predictions.fixture_id) as league_id,
                COUNT(*) as total,
                SUM(CASE WHEN is_correct = 1 THEN 1 ELSE 0 END) as correct
            ')
            ->groupBy('league_id')
            ->get()
            ->map(function ($stat) {
                $league = League::find($stat->league_id);
                return [
                    'league' => $league,
                    'total' => $stat->total,
                    'correct' => $stat->correct,
                    'rate' => $stat->total > 0 ? round(($stat->correct / $stat->total) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('rate');

        // === Weekly Trend (last 8 weeks) ===
        $weeklyTrend = [];
        for ($i = 7; $i >= 0; $i--) {
            $start = now()->subWeeks($i)->startOfWeek();
            $end = now()->subWeeks($i)->endOfWeek();
            $total = Prediction::whereNotNull('is_correct')
                ->whereHas('fixture', fn($q) => $q->whereBetween('match_date', [$start, $end]))
                ->count();
            $correct = Prediction::where('is_correct', true)
                ->whereHas('fixture', fn($q) => $q->whereBetween('match_date', [$start, $end]))
                ->count();
            $weeklyTrend[] = [
                'week' => $start->format('d/m'),
                'total' => $total,
                'correct' => $correct,
                'rate' => $total > 0 ? round(($correct / $total) * 100, 1) : 0,
            ];
        }

        // === Parlay Performance ===
        $parlayStats = [
            'total' => Parlay::count(),
            'won' => Parlay::where('status', 'won')->count(),
            'lost' => Parlay::where('status', 'lost')->count(),
            'pending' => Parlay::where('status', 'pending')->count(),
        ];
        $parlayStats['win_rate'] = $parlayStats['total'] > 0 ? round(($parlayStats['won'] / max(1, $parlayStats['won'] + $parlayStats['lost'])) * 100, 1) : 0;

        $leagues = League::where('is_active', true)->orderBy('name')->get();

        return view('history.index', compact(
            'predictions', 'totalPredictions', 'correctPredictions', 'winRate',
            'statsByGrade', 'statsByBetType', 'statsByLeague', 'weeklyTrend',
            'parlayStats', 'leagues'
        ));
    }

    private function calcBetTypeAccuracy(): array
    {
        $total = Prediction::whereNotNull('is_correct')->count();
        $correct = Prediction::where('is_correct', true)->count();
        return [
            'total' => $total,
            'correct' => $correct,
            'rate' => $total > 0 ? round(($correct / $total) * 100, 1) : 0,
        ];
    }

    private function calcOverUnderAccuracy(float $line): array
    {
        $predictions = Prediction::whereNotNull('is_correct')
            ->with('fixture')
            ->get();

        $total = 0; $correct = 0;
        foreach ($predictions as $p) {
            if (!$p->fixture || $p->fixture->status !== 'FT') continue;
            $totalGoals = $p->fixture->total_goals;
            $predictedOver = $p->over_25_prob >= 50;
            $actualOver = $totalGoals > $line;
            $total++;
            if ($predictedOver === $actualOver) $correct++;
        }

        return [
            'total' => $total,
            'correct' => $correct,
            'rate' => $total > 0 ? round(($correct / $total) * 100, 1) : 0,
        ];
    }

    private function calcBttsAccuracy(): array
    {
        $predictions = Prediction::whereNotNull('is_correct')
            ->with('fixture')
            ->get();

        $total = 0; $correct = 0;
        foreach ($predictions as $p) {
            if (!$p->fixture || $p->fixture->status !== 'FT') continue;
            $predictedBtts = $p->btts_prob >= 50;
            $actualBtts = $p->fixture->home_goals > 0 && $p->fixture->away_goals > 0;
            $total++;
            if ($predictedBtts === $actualBtts) $correct++;
        }

        return [
            'total' => $total,
            'correct' => $correct,
            'rate' => $total > 0 ? round(($correct / $total) * 100, 1) : 0,
        ];
    }
}
