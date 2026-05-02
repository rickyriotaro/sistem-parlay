<?php

// Regenerate all predictions with the improved engine

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Prediction;
use App\Models\Fixture;
use App\Services\PredictionEngine;
use App\Services\ApiFootballService;

// Delete existing predictions
$deleted = Prediction::count();
Prediction::truncate();
echo "Deleted {$deleted} old predictions\n";

// Get upcoming fixtures
$upcoming = Fixture::where('status', 'NS')
    ->where('match_date', '>=', now())
    ->where('match_date', '<=', now()->addDays(3))
    ->with(['homeTeam', 'awayTeam', 'league'])
    ->get();

echo "Found {$upcoming->count()} upcoming fixtures to predict\n\n";

$engine = app(PredictionEngine::class);

$count = 0;
foreach ($upcoming as $fixture) {
    echo "Predicting: {$fixture->homeTeam->name} vs {$fixture->awayTeam->name}...";
    
    $prediction = $engine->predict($fixture);
    
    if ($prediction) {
        echo " ✅ H:{$prediction->home_win_prob}% D:{$prediction->draw_prob}% A:{$prediction->away_win_prob}% → {$prediction->predicted_outcome} ({$prediction->confidence}⭐)\n";
        $count++;
    } else {
        echo " ❌ Failed\n";
    }
}

echo "\n✅ Regenerated {$count} predictions\n";
