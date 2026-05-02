<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Prediction;
use App\Models\Parlay;
use App\Services\ParlayService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(ParlayService $parlayService)
    {
        // Today's fixtures
        $todayFixtures = Fixture::with(['homeTeam', 'awayTeam', 'league', 'prediction'])
            ->whereDate('match_date', today())
            ->orderBy('match_date')
            ->get();

        // Upcoming fixtures (next 3 days)
        $upcomingFixtures = Fixture::with(['homeTeam', 'awayTeam', 'league', 'prediction'])
            ->where('status', 'NS')
            ->where('match_date', '>', now())
            ->where('match_date', '<=', now()->addDays(3))
            ->orderBy('match_date')
            ->take(20)
            ->get();

        // Recent results
        $recentResults = Fixture::with(['homeTeam', 'awayTeam', 'league', 'prediction'])
            ->where('status', 'FT')
            ->orderBy('match_date', 'desc')
            ->take(10)
            ->get();

        // Prediction stats
        $totalPredictions = Prediction::whereNotNull('is_correct')->count();
        $correctPredictions = Prediction::where('is_correct', true)->count();
        $winRate = $totalPredictions > 0 ? round(($correctPredictions / $totalPredictions) * 100, 1) : 0;

        // Parlay recommendations
        $recommendations = $parlayService->generateRecommendations();

        // Active leagues
        $activeLeagues = League::where('is_active', true)
            ->orderBy('country')
            ->get();

        // ===== Phase 2: Premium Dashboard Data =====

        // Pick of the Day — highest confidence upcoming match
        $pickOfDay = Prediction::with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league'])
            ->whereHas('fixture', fn($q) => $q->where('status', 'NS')->where('match_date', '>=', now()))
            ->whereNotNull('confidence_score')
            ->orderByDesc('confidence_score')
            ->first();

        // Top 5 highest confidence matches today/upcoming
        $topPicks = Prediction::with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league'])
            ->whereHas('fixture', fn($q) => $q->where('status', 'NS')->where('match_date', '>=', now()))
            ->whereNotNull('confidence_score')
            ->orderByDesc('confidence_score')
            ->take(5)
            ->get();

        // Parlay stats
        $totalParlays = Parlay::count();
        $wonParlays = Parlay::where('status', 'won')->count();
        $parlayWinRate = $totalParlays > 0 ? round(($wonParlays / $totalParlays) * 100, 1) : 0;

        // Average confidence score
        $avgConfidence = Prediction::whereHas('fixture', fn($q) => $q->where('status', 'NS'))
            ->whereNotNull('confidence_score')
            ->avg('confidence_score') ?? 0;

        // Confidence distribution
        $confDistribution = [
            's' => Prediction::whereHas('fixture', fn($q) => $q->where('status', 'NS'))->where('confidence_score', '>=', 85)->count(),
            'a' => Prediction::whereHas('fixture', fn($q) => $q->where('status', 'NS'))->whereBetween('confidence_score', [70, 84])->count(),
            'b' => Prediction::whereHas('fixture', fn($q) => $q->where('status', 'NS'))->whereBetween('confidence_score', [55, 69])->count(),
            'c' => Prediction::whereHas('fixture', fn($q) => $q->where('status', 'NS'))->whereBetween('confidence_score', [40, 54])->count(),
            'd' => Prediction::whereHas('fixture', fn($q) => $q->where('status', 'NS'))->where('confidence_score', '<', 40)->count(),
        ];

        return view('dashboard', compact(
            'todayFixtures', 'upcomingFixtures', 'recentResults',
            'totalPredictions', 'correctPredictions', 'winRate',
            'recommendations', 'activeLeagues',
            'pickOfDay', 'topPicks', 'totalParlays', 'wonParlays',
            'parlayWinRate', 'avgConfidence', 'confDistribution'
        ));
    }
}
