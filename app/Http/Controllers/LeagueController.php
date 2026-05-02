<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\League;
use App\Models\Standing;
use Illuminate\Http\Request;

class LeagueController extends Controller
{
    public function index(Request $request)
    {
        $query = League::where('is_active', true);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%");
            });
        }

        if ($request->has('country')) {
            $query->where('country', $request->country);
        }

        $leagues = $query->orderBy('country')->orderBy('name')->get();
        $countries = League::where('is_active', true)
            ->whereNotNull('country')
            ->distinct()
            ->pluck('country')
            ->sort();

        return view('leagues.index', compact('leagues', 'countries'));
    }

    public function show(League $league)
    {
        // Get standings - try current season, then fall back to any available season
        $standings = Standing::where('league_id', $league->id)
            ->with('team')
            ->orderBy('season', 'desc')
            ->orderBy('rank')
            ->get()
            ->unique('team_id')
            ->sortBy('rank')
            ->values();

        $upcomingFixtures = Fixture::where('league_id', $league->id)
            ->where('status', 'NS')
            ->where('match_date', '>=', now())
            ->with(['homeTeam', 'awayTeam', 'prediction'])
            ->orderBy('match_date')
            ->take(20)
            ->get();

        $recentResults = Fixture::where('league_id', $league->id)
            ->where('status', 'FT')
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('match_date', 'desc')
            ->take(20)
            ->get();

        return view('leagues.show', compact('league', 'standings', 'upcomingFixtures', 'recentResults'));
    }
}
