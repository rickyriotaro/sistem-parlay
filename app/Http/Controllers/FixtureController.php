<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Services\ApiFootballService;
use App\Services\PredictionEngine;
use Illuminate\Http\Request;

class FixtureController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->get('date', today()->format('Y-m-d'));

        $fixtures = Fixture::with(['homeTeam', 'awayTeam', 'league', 'prediction'])
            ->whereDate('match_date', $date)
            ->orderBy('match_date')
            ->get()
            ->groupBy(fn($f) => $f->league->name ?? 'Unknown');

        $dates = collect();
        for ($i = -3; $i <= 10; $i++) {
            $d = now()->addDays($i)->format('Y-m-d');
            $dates->push([
                'date' => $d,
                'label' => now()->addDays($i)->format('D d/m'),
                'active' => $d === $date,
                'is_today' => $i === 0,
            ]);
        }

        return view('fixtures.index', compact('fixtures', 'dates', 'date'));
    }

    public function show(Fixture $fixture, PredictionEngine $engine)
    {
        $fixture->load(['homeTeam', 'awayTeam', 'league', 'prediction']);

        // Generate prediction if not exists
        if (!$fixture->prediction && $fixture->status === 'NS') {
            $engine->predict($fixture);
            $fixture->load('prediction');
        }

        $prediction = $fixture->prediction;

        // Get H2H from database
        $h2h = Fixture::where('status', 'FT')
            ->where(function($q) use ($fixture) {
                $q->where(function($q2) use ($fixture) {
                    $q2->where('home_team_id', $fixture->home_team_id)
                       ->where('away_team_id', $fixture->away_team_id);
                })->orWhere(function($q2) use ($fixture) {
                    $q2->where('home_team_id', $fixture->away_team_id)
                       ->where('away_team_id', $fixture->home_team_id);
                });
            })
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('match_date', 'desc')
            ->take(10)
            ->get();

        // Home team recent form
        $homeForm = Fixture::where('status', 'FT')
            ->where(function($q) use ($fixture) {
                $q->where('home_team_id', $fixture->home_team_id)
                  ->orWhere('away_team_id', $fixture->home_team_id);
            })
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('match_date', 'desc')
            ->take(5)
            ->get();

        // Away team recent form
        $awayForm = Fixture::where('status', 'FT')
            ->where(function($q) use ($fixture) {
                $q->where('home_team_id', $fixture->away_team_id)
                  ->orWhere('away_team_id', $fixture->away_team_id);
            })
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('match_date', 'desc')
            ->take(5)
            ->get();

        return view('fixtures.show', compact('fixture', 'prediction', 'h2h', 'homeForm', 'awayForm'));
    }
}
