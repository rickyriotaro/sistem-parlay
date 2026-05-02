<?php

namespace App\Http\Controllers;

use App\Models\Parlay;
use App\Models\Prediction;
use App\Services\ParlayService;
use Illuminate\Http\Request;

class ParlayController extends Controller
{
    public function index()
    {
        $parlays = Parlay::with(['items.fixture.homeTeam', 'items.fixture.awayTeam', 'items.prediction'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('parlays.index', compact('parlays'));
    }

    public function create(ParlayService $parlayService)
    {
        $predictions = Prediction::whereHas('fixture', function ($q) {
            $q->where('status', 'NS')
              ->where('match_date', '>=', now())
              ->where('match_date', '<=', now()->addDays(3));
        })
        ->with(['fixture.homeTeam', 'fixture.awayTeam', 'fixture.league'])
        ->orderByDesc('confidence_score') // Sort by premium confidence
        ->get();

        $recommendations = $parlayService->generateRecommendations();

        // Phase 3: Auto Safe Parlay
        $autoSafe = $parlayService->generateAutoSafeParlay();

        return view('parlays.create', compact('predictions', 'recommendations', 'autoSafe'));
    }

    public function store(Request $request, ParlayService $parlayService)
    {
        $request->validate([
            'selections' => 'required|array|min:2',
            'selections.*.prediction_id' => 'required|exists:predictions,id',
            'selections.*.bet_type' => 'required|in:1x2,over_under,btts',
            'selections.*.bet_pick' => 'required|string',
            'name' => 'nullable|string|max:255',
        ]);

        $parlay = $parlayService->createParlay(
            $request->selections,
            $request->name
        );

        return redirect()->route('parlays.show', $parlay)
            ->with('success', 'Parlay berhasil dibuat! 🎯');
    }

    /**
     * PHASE 3: Risk analysis endpoint (AJAX)
     */
    public function analyzeRisk(Request $request, ParlayService $parlayService)
    {
        $request->validate([
            'selections' => 'required|array|min:1',
            'selections.*.prediction_id' => 'required|exists:predictions,id',
            'selections.*.bet_type' => 'required|in:1x2,over_under,btts',
            'selections.*.bet_pick' => 'required|string',
        ]);

        $analysis = $parlayService->analyzeRisk($request->selections);

        return response()->json($analysis);
    }

    public function storeRecommended(Request $request, ParlayService $parlayService)
    {
        $request->validate([
            'type' => 'required|string',
        ]);

        // Handle Auto Safe Parlay
        if ($request->type === 'auto_safe') {
            $autoSafe = $parlayService->generateAutoSafeParlay();
            if (!$autoSafe) {
                return back()->with('error', 'Tidak cukup data untuk Auto Safe Parlay');
            }

            $selections = array_map(fn($pick) => [
                'prediction_id' => $pick['prediction_id'],
                'bet_type' => $pick['bet_type'],
                'bet_pick' => $pick['bet_pick'],
            ], $autoSafe['picks']);

            $parlay = $parlayService->createParlay($selections, $autoSafe['name'], 'auto_safe');
            return redirect()->route('parlays.show', $parlay)->with('success', '🤖 Auto Safe Parlay berhasil dibuat!');
        }

        $recommendations = $parlayService->generateRecommendations();
        $type = $request->type;

        if (!isset($recommendations[$type])) {
            return back()->with('error', 'Rekomendasi tidak ditemukan');
        }

        $rec = $recommendations[$type];
        $selections = array_map(fn($pick) => [
            'prediction_id' => $pick['prediction_id'],
            'bet_type' => $pick['bet_type'],
            'bet_pick' => $pick['bet_pick'],
        ], $rec['picks']);

        $existingCount = Parlay::where('name', $rec['name'])
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        $parlay = $parlayService->createParlay(
            $selections,
            $rec['name'] . ($existingCount > 0 ? ' #' . ($existingCount + 1) : ''),
            $rec['type']
        );

        $message = 'Parlay rekomendasi berhasil dibuat! 🎯';
        if ($existingCount > 0) {
            $message .= " (Kamu sudah punya {$existingCount} parlay serupa hari ini)";
        }

        return redirect()->route('parlays.show', $parlay)
            ->with('success', $message);
    }

    public function show(Parlay $parlay)
    {
        $parlay->load(['items.fixture.homeTeam', 'items.fixture.awayTeam', 'items.fixture.league', 'items.prediction']);

        return view('parlays.show', compact('parlay'));
    }

    public function destroy(Parlay $parlay)
    {
        $parlay->delete();
        return redirect()->route('parlays.index')
            ->with('success', 'Parlay dihapus');
    }
}
